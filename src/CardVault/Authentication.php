<?php
declare(strict_types=1);

namespace App\CardVault;

use Psr\Log\LoggerInterface;

/**
 * Login state. The session only stores the user id; the User is loaded once
 * per request from the database so a deleted or changed account takes effect
 * immediately.
 */
final class Authentication
{
    private ?User $user = null;
    private bool $resolved = false;

    public function __construct(
        private readonly UserRepository $users,
        private readonly UserSession $session,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function user(): ?User
    {
        if (!$this->resolved) {
            $id = $this->session->userId();
            $this->user = $id === null ? null : $this->users->find($id);
            $this->resolved = true;
        }
        return $this->user;
    }

    /** Try a username-or-email and password; null when they do not match. */
    public function attempt(string $login, string $password): ?User
    {
        $user = $login === '' ? null : $this->users->findByLogin($login);

        if ($user === null || !$user->verifyPassword($password)) {
            $this->logger->warning('Login failed.', ['login' => $login]);
            return null;
        }

        $this->login($user);
        $this->logger->info('Login succeeded.', ['user_id' => $user->id, 'username' => $user->username]);
        return $user;
    }

    public function login(User $user): void
    {
        $this->session->login((int) $user->id);
        $this->user = $user;
        $this->resolved = true;
    }

    public function logout(): void
    {
        $this->logger->info('Logout.', ['user_id' => $this->user()?->id]);
        $this->session->logout();
        $this->user = null;
        $this->resolved = true;
    }
}
