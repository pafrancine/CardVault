<?php
declare(strict_types=1);

namespace App\CardVault;

use InvalidArgumentException;
use PDO;

abstract class DatabaseFactory
{
    public function __construct(protected readonly DatabaseConfig $config)
    {
    }

    abstract public function createDatabase(): Database;

    public function connect(): PDO
    {
        return $this->createDatabase()->getConnection();
    }

    public static function forConfiguration(DatabaseConfig $config): self
    {
        return match ($config->driver) {
            'mysql' => new MySqlDatabaseFactory($config),
            default => throw new InvalidArgumentException('Unsupported driver.'),
        };
    }
}
