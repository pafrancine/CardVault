<?php
declare(strict_types=1);

namespace App\CardVault;

use Psr\Log\LoggerInterface;
use Twig\Environment;

/**
 * CRUD for the primary resource. Anyone may list and view binders; only the
 * owner (or an administrator) may create, change or delete them.
 */
final class BinderController extends Controller
{
    public const int PER_PAGE = 12;
    public const int CARDS_PER_PAGE = 25;

    /** @param list<BinderOrdering> $orderings */
    public function __construct(
        Environment $twig,
        UserSession $session,
        Authentication $auth,
        private readonly BinderRepository $binders,
        private readonly CardRepository $cards,
        private readonly LoggerInterface $logger,
        private readonly array $orderings,
    ) {
        parent::__construct($twig, $session, $auth);
    }

    public function list(string $keyword, string $set, BinderOrdering $ordering, int $page): Response
    {
        $total = $this->binders->count($keyword, $set, null);
        $paginator = new Paginator($total, self::PER_PAGE, $page);
        $binders = $this->binders->search($keyword, $set, $ordering, null, $paginator->perPage, $paginator->offset());

        return $this->render('binder/list.html.twig', [
            'binders' => $binders,
            'paginator' => $paginator,
            'keyword' => $keyword,
            'set' => $set,
            'ordering' => $ordering,
            'orderings' => $this->orderings,
            'sets' => $this->cards->distinctSets(),
        ]);
    }

    public function show(int $id, string $keyword, CardSort $sort, int $page): Response
    {
        $binder = $this->find($id);
        $total = $this->cards->countByBinder($id, $keyword);
        $paginator = new Paginator($total, self::CARDS_PER_PAGE, $page);
        $cards = $this->cards->findByBinder($id, $keyword, $sort, $paginator->perPage, $paginator->offset());
        $user = $this->auth->user();

        return $this->render('binder/show.html.twig', [
            'binder' => $binder,
            'cards' => $cards,
            'paginator' => $paginator,
            'keyword' => $keyword,
            'sort' => $sort,
            'sorts' => CardSort::cases(),
            'canEdit' => $user !== null && $user->canEdit($binder),
        ]);
    }

    public function create(): Response
    {
        $this->requireUser('binder-create');
        return $this->form(null, [], []);
    }

    public function store(array $post): Response
    {
        $user = $this->requireUser('binder-create');
        $this->requireCsrfToken($post);

        [$values, $errors] = $this->validate($post);
        if ($errors !== []) {
            return $this->form(null, $values, $errors);
        }

        $binder = new Binder((int) $user->id, $values['title'], $values['description']);
        $id = $this->binders->insert($binder);
        $this->logger->info('Binder created.', ['binder_id' => $id, 'user_id' => $user->id]);
        $this->session->notice('Binder created. Start adding cards!');

        return $this->redirectTo('binder', ['id' => $id]);
    }

    public function edit(int $id): Response
    {
        $user = $this->requireUser('binder-edit', ['id' => $id]);
        $binder = $this->find($id);
        $this->authorize($user, $binder);

        return $this->form($binder, ['title' => $binder->title, 'description' => $binder->description ?? ''], []);
    }

    public function update(int $id, array $post): Response
    {
        $user = $this->requireUser('binder-edit', ['id' => $id]);
        $this->requireCsrfToken($post);
        $binder = $this->find($id);
        $this->authorize($user, $binder);

        [$values, $errors] = $this->validate($post);
        if ($errors !== []) {
            return $this->form($binder, $values, $errors);
        }

        $binder->title = $values['title'];
        $binder->description = $values['description'];
        $this->binders->update($binder);
        $this->logger->info('Binder updated.', ['binder_id' => $id, 'user_id' => $user->id]);
        $this->session->notice('Binder updated.');

        return $this->redirectTo('binder', ['id' => $id]);
    }

    public function destroy(int $id, array $post): Response
    {
        $user = $this->requireUser('account');
        $this->requireCsrfToken($post);
        $binder = $this->find($id);
        $this->authorize($user, $binder);

        $this->binders->delete($id);
        $this->logger->info('Binder deleted.', ['binder_id' => $id, 'user_id' => $user->id, 'cards' => $binder->cardCount]);
        $this->session->notice('Binder "' . $binder->title . '" and its cards were deleted.');

        return $this->redirectTo('account');
    }

    private function find(int $id): Binder
    {
        return $this->binders->find($id)
            ?? throw new RecordNotFoundException('That binder does not exist. It may have been deleted.');
    }

    private function authorize(User $user, Binder $binder): void
    {
        if (!$user->canEdit($binder)) {
            throw new AccessDeniedException('Only the owner of this binder can change it.');
        }
    }

    /**
     * Friendly, per-field messages. The Binder model enforces the same rules
     * (and throws) so nothing invalid can reach the database by another path.
     *
     * @return array{0: array{title: string, description: string}, 1: array<string, string>}
     */
    private function validate(array $post): array
    {
        $values = [
            'title' => RequestInput::text($post['title'] ?? null),
            'description' => RequestInput::text($post['description'] ?? null),
        ];
        $errors = [];

        if ($values['title'] === '') {
            $errors['title'] = 'Give the binder a title.';
        } elseif (mb_strlen($values['title']) < Binder::TITLE_MIN) {
            $errors['title'] = 'The title needs at least ' . Binder::TITLE_MIN . ' characters.';
        } elseif (mb_strlen($values['title']) > Binder::TITLE_MAX) {
            $errors['title'] = 'Keep the title to ' . Binder::TITLE_MAX . ' characters or fewer.';
        }

        if (mb_strlen($values['description']) > Binder::DESCRIPTION_MAX) {
            $errors['description'] = 'Keep the description to ' . Binder::DESCRIPTION_MAX . ' characters or fewer.';
        }

        if ($errors !== []) {
            $this->logger->warning('Binder input rejected.', ['fields' => array_keys($errors)]);
        }

        return [$values, $errors];
    }

    private function form(?Binder $binder, array $values, array $errors): Response
    {
        return $this->render('binder/form.html.twig', [
            'binder' => $binder,
            'values' => $values,
            'errors' => $errors,
        ], $errors === [] ? 200 : 422);
    }
}
