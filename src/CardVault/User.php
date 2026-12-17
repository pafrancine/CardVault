<?php
declare(strict_types=1);

namespace App\CardVault;

class User
{
    public const int USERNAME_MIN = 3;
    public const int USERNAME_MAX = 30;
    public const int EMAIL_MAX = 190;
    public const int PASSWORD_MIN = 8;

    public private(set) ?int $id;

    public private(set) UserRole $role;

    public private(set) string $passwordHash;

    public private(set) string $createdAt;

    public string $username {
        set {
            $value = trim($value);

            if ($value === '') {
                throw new EmptyValueException('Username cannot be empty.');
            }

            if (mb_strlen($value) > self::USERNAME_MAX) {
                throw new ValueTooLongException('Username exceeds the maximum length.');
            }

            if (mb_strlen($value) < self::USERNAME_MIN || preg_match('/^[A-Za-z0-9_]+$/', $value) !== 1) {
                throw new CardVaultInvalidFormatException('Username may only contain letters, numbers and underscores.');
            }

            $this->username = $value;
        }
    }

    public string $email {
        set {
            $value = mb_strtolower(trim($value));

            if ($value === '') {
                throw new EmptyValueException('Email cannot be empty.');
            }

            if (mb_strlen($value) > self::EMAIL_MAX) {
                throw new ValueTooLongException('Email exceeds the maximum length.');
            }

            if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                throw new CardVaultInvalidFormatException('Email address is not valid.');
            }

            $this->email = $value;
        }
    }

    public function __construct(
        string $username,
        string $email,
        string $passwordHash,
        UserRole $role = UserRole::USER,
        ?int $id = null,
        string $createdAt = '',
    ) {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->role = $role;
        $this->createdAt = $createdAt;
    }

    /** Hash a new account's password; the plain text is never stored. */
    public static function register(string $username, string $email, string $password): self
    {
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            throw new CardVaultInvalidFormatException('Password is too short.');
        }
        return new self($username, $email, password_hash($password, PASSWORD_DEFAULT));
    }

    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    /** Owners and administrators may change a binder; everyone else may only look. */
    public function canEdit(Binder $binder): bool
    {
        return $this->isAdmin() || $binder->isOwnedBy($this);
    }
}
