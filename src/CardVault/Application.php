<?php
declare(strict_types=1);

namespace App\CardVault;

use PDOException;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/**
 * Front controller logic: builds the object graph once per request, then
 * dispatches the action named in the query string to a controller method.
 */
final class Application
{
    /** @var list<BinderOrdering> the first one is the default */
    private array $orderings;

    private UserSession $session;
    private Authentication $auth;
    private DefaultController $defaults;
    private AccountController $accounts;
    private BinderController $binders;
    private CardController $cards;
    private ApiController $api;

    public function __construct(
        string $root,
        DatabaseConfig $config,
        private readonly LoggerInterface $logger,
        array &$sessionData,
    ) {
        $connection = DatabaseFactory::forConfiguration($config)->connect();
        $users = new UserRepository($connection);
        $binders = new BinderRepository($connection);
        $cards = new CardRepository($connection);

        $this->session = new UserSession($sessionData);
        $this->auth = new Authentication($users, $this->session, $logger);

        $this->orderings = [
            new NewestFirstOrdering(),
            new OldestFirstOrdering(),
            new HighestValueOrdering(),
            new MostCardsOrdering(),
            new TitleOrdering(),
        ];

        $twig = new Environment(
            new FilesystemLoader($root . '/templates/cardvault'),
            ['autoescape' => 'html', 'strict_variables' => true],
        );
        $twig->addFunction(new TwigFunction('path', self::path(...)));

        $this->defaults = new DefaultController($twig, $this->session, $this->auth, $binders);
        $this->accounts = new AccountController($twig, $this->session, $this->auth, $users, $binders, $logger);
        $this->binders = new BinderController($twig, $this->session, $this->auth, $binders, $cards, $logger, $this->orderings);
        $this->cards = new CardController($twig, $this->session, $this->auth, $binders, $cards, $logger);
        $this->api = new ApiController($twig, $this->session, $this->auth, $binders, $cards);
    }

    /** Build a link to an action: index.php?action=binder&id=3 */
    public static function path(string $action, array $parameters = []): string
    {
        $parameters = array_filter(
            $parameters,
            static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== false,
        );
        return 'index.php?' . http_build_query(['action' => $action] + $parameters);
    }

    public function run(string $method, array $query, array $post): Response
    {
        $action = $query['action'] ?? 'home';
        if (!is_string($action)) {
            return $this->defaults->error('Action must be a string.', 400);
        }
        $isApi = str_starts_with($action, 'api-');

        try {
            return $this->dispatch($action, $method === 'POST', $query, $post);
        } catch (AuthenticationRequiredException) {
            return Response::redirect(self::path('login'));
        } catch (InvalidCsrfTokenException $error) {
            $this->logger->warning('Form token rejected.', $this->context($action));
            return $this->failure($isApi, 'Your form token expired or did not match. Go back, reload the page and try again.', 403);
        } catch (AccessDeniedException $error) {
            $this->logger->warning('Access denied.', $this->context($action) + ['reason' => $error->getMessage()]);
            return $this->failure($isApi, $error->getMessage(), 403);
        } catch (RecordNotFoundException $error) {
            return $this->failure($isApi, $error->getMessage(), 404);
        } catch (PDOException $error) {
            // Never show the driver's message: it can contain table names or credentials.
            $this->logger->error('Database request failed.', $this->context($action) + ['exception' => $error]);
            return $this->failure($isApi, 'The vault database could not be reached. Please try again in a moment.', 500);
        }
    }

    private function dispatch(string $action, bool $isPost, array $query, array $post): Response
    {
        $id = RequestInput::positiveId($query['id'] ?? null);
        $page = RequestInput::page($query['page'] ?? null);
        $keyword = RequestInput::text($query['q'] ?? null);
        $set = RequestInput::text($query['set'] ?? null);
        $ordering = $this->orderingFor($query['sort'] ?? null);

        return match ($action) {
            'home' => $this->defaults->homepage(),

            'register' => $isPost ? $this->accounts->register($post) : $this->accounts->showRegister(),
            'login' => $isPost ? $this->accounts->login($post) : $this->accounts->showLogin(),
            'logout' => $isPost ? $this->accounts->logout($post) : $this->postOnly(),
            'account' => $this->accounts->vault(),

            'binders' => $this->binders->list($keyword, $set, $ordering, $page),
            'binder' => $this->withId($id, fn (int $id): Response => $this->binders->show(
                $id,
                RequestInput::text($query['cq'] ?? null),
                CardSort::fromInput($query['csort'] ?? null),
                $page,
            )),
            'binder-create' => $isPost ? $this->binders->store($post) : $this->binders->create(),
            'binder-edit' => $this->withId($id, fn (int $id): Response => $isPost
                ? $this->binders->update($id, $post)
                : $this->binders->edit($id)),
            'binder-delete' => $this->withId($id, fn (int $id): Response => $isPost
                ? $this->binders->destroy($id, $post)
                : $this->postOnly()),

            'card-create' => $this->withId($id, fn (int $id): Response => $isPost
                ? $this->cards->store($id, $post)
                : $this->cards->create($id)),
            'card-edit' => $this->withId($id, fn (int $id): Response => $isPost
                ? $this->cards->update($id, $post)
                : $this->cards->edit($id)),
            'card-delete' => $this->withId($id, fn (int $id): Response => $isPost
                ? $this->cards->destroy($id, $post)
                : $this->postOnly()),

            'api-binders' => $this->api->binders($keyword, $set, $ordering, $page),
            'api-binder' => $id === null
                ? Response::json(['error' => 'Supply a positive integer id.'], 400)
                : $this->api->binder($id),

            default => $this->defaults->error('Page not found.', 404),
        };
    }

    private function orderingFor(mixed $key): BinderOrdering
    {
        foreach ($this->orderings as $ordering) {
            if ($ordering->key() === $key) {
                return $ordering;
            }
        }
        return $this->orderings[0];
    }

    private function withId(?int $id, callable $handler): Response
    {
        return $id === null
            ? $this->defaults->error('Supply a positive integer ID.', 400)
            : $handler($id);
    }

    private function postOnly(): Response
    {
        return $this->defaults->error('This action changes data, so it only accepts a form submission (POST).', 405);
    }

    private function failure(bool $isApi, string $message, int $status): Response
    {
        return $isApi
            ? Response::json(['error' => $message], $status)
            : $this->defaults->error($message, $status);
    }

    private function context(string $action): array
    {
        return ['action' => $action, 'user_id' => $this->auth->user()?->id];
    }
}
