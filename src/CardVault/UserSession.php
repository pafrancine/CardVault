<?php
declare(strict_types=1);

namespace App\CardVault;

use RuntimeException;
use UnexpectedValueException;

/**
 * Everything Card Vault keeps in $_SESSION: who is logged in, the CSRF token,
 * a one-time notice for the next page and where to go after logging in.
 * The model's state stays connected to the server-side session array.
 */
final class UserSession
{
    public const KEY = 'card_vault';

    private array $state;

    public function __construct(array &$session)
    {
        if (!array_key_exists(self::KEY, $session)) {
            $session[self::KEY] = [
                'user_id' => null,
                'csrf_token' => bin2hex(random_bytes(32)),
                'notice' => null,
                'intended' => null,
            ];
        }

        $state = $session[self::KEY];
        if (!is_array($state)
            || !array_key_exists('user_id', $state)
            || !array_key_exists('csrf_token', $state)
            || ($state['user_id'] !== null && !is_int($state['user_id']))
            || !is_string($state['csrf_token'])
            || preg_match('/\A[0-9a-f]{64}\z/', $state['csrf_token']) !== 1) {
            throw new UnexpectedValueException('The stored session state is invalid.');
        }

        $this->state =& $session[self::KEY];
    }

    public function userId(): ?int
    {
        return $this->state['user_id'];
    }

    public function login(int $userId): void
    {
        // A new session id on login defeats session fixation.
        if (session_status() === PHP_SESSION_ACTIVE && !session_regenerate_id(true)) {
            throw new RuntimeException('The session id could not be regenerated.');
        }
        $this->state['user_id'] = $userId;
        $this->state['csrf_token'] = bin2hex(random_bytes(32));
    }

    public function logout(): void
    {
        $this->state['user_id'] = null;
        $this->state['intended'] = null;
        $this->state['csrf_token'] = bin2hex(random_bytes(32));
        if (session_status() === PHP_SESSION_ACTIVE && !session_regenerate_id(true)) {
            throw new RuntimeException('The session id could not be regenerated.');
        }
    }

    public function csrfToken(): string
    {
        return $this->state['csrf_token'];
    }

    public function csrfTokenMatches(mixed $submitted): bool
    {
        return is_string($submitted) && hash_equals($this->state['csrf_token'], $submitted);
    }

    /** Queue a one-time message for the next rendered page. */
    public function notice(string $message): void
    {
        $this->state['notice'] = $message;
    }

    public function pullNotice(): ?string
    {
        $notice = $this->state['notice'] ?? null;
        $this->state['notice'] = null;
        return is_string($notice) ? $notice : null;
    }

    /** Remember a local path so a guest can be sent back there after logging in. */
    public function rememberIntended(string $path): void
    {
        if (str_starts_with($path, 'index.php?')) {
            $this->state['intended'] = $path;
        }
    }

    public function pullIntended(): ?string
    {
        $intended = $this->state['intended'] ?? null;
        $this->state['intended'] = null;
        return is_string($intended) && str_starts_with($intended, 'index.php?') ? $intended : null;
    }
}
