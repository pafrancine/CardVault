<?php
declare(strict_types=1);

namespace App\CardVault;

use Twig\Environment;

abstract class Controller
{
    public function __construct(
        protected readonly Environment $twig,
        protected readonly UserSession $session,
        protected readonly Authentication $auth,
    ) {
    }

    protected function render(string $template, array $arguments = [], int $status = 200): Response
    {
        $arguments += [
            'currentUser' => $this->auth->user(),
            'csrfToken' => $this->session->csrfToken(),
            'notice' => $this->session->pullNotice(),
            'errors' => [],
            'values' => [],
        ];
        return new Response($this->twig->render($template, $arguments), $status);
    }

    protected function redirectTo(string $action, array $parameters = []): Response
    {
        return Response::redirect(Application::path($action, $parameters));
    }

    /**
     * Guests are sent to the login page and brought back afterwards.
     */
    protected function requireUser(string $action, array $parameters = []): User
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->session->rememberIntended(Application::path($action, $parameters));
            $this->session->notice('Please log in to continue.');
            throw new AuthenticationRequiredException('This page needs a logged-in user.');
        }
        return $user;
    }

    /**
     * Every state-changing POST carries the session's CSRF token in a hidden field.
     */
    protected function requireCsrfToken(array $post): void
    {
        if (!$this->session->csrfTokenMatches($post['_token'] ?? null)) {
            throw new InvalidCsrfTokenException('The form token is missing or expired.');
        }
    }
}
