<?php
declare(strict_types=1);

namespace App\CardVault;

use PDO;

final class UserRepository
{
    private const string COLUMNS = 'id, username, email, password_hash, role, created_at';

    public function __construct(private readonly PDO $connection)
    {
    }

    public function find(int $id): ?User
    {
        $statement = $this->connection->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
        return $row === false ? null : $this->createUser($row);
    }

    /** Look an account up by either username or email address (both are unique). */
    public function findByLogin(string $login): ?User
    {
        $statement = $this->connection->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE email = :email OR username = :username LIMIT 1',
        );
        $statement->bindValue(':email', mb_strtolower($login), PDO::PARAM_STR);
        $statement->bindValue(':username', $login, PDO::PARAM_STR);
        $statement->execute();
        $row = $statement->fetch();
        return $row === false ? null : $this->createUser($row);
    }

    public function usernameExists(string $username): bool
    {
        $statement = $this->connection->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
        $statement->bindValue(':username', $username, PDO::PARAM_STR);
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->connection->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $statement->bindValue(':email', mb_strtolower($email), PDO::PARAM_STR);
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }

    /** Store a new account and return its id. */
    public function insert(User $user): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :hash, :role)',
        );
        $statement->bindValue(':username', $user->username, PDO::PARAM_STR);
        $statement->bindValue(':email', $user->email, PDO::PARAM_STR);
        $statement->bindValue(':hash', $user->passwordHash, PDO::PARAM_STR);
        $statement->bindValue(':role', $user->role->value, PDO::PARAM_STR);
        $statement->execute();
        return (int) $this->connection->lastInsertId();
    }

    private function createUser(array $row): User
    {
        return new User(
            $row['username'],
            $row['email'],
            $row['password_hash'],
            UserRole::from($row['role']),
            (int) $row['id'],
            (string) $row['created_at'],
        );
    }
}
