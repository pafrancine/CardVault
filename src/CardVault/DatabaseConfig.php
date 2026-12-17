<?php
declare(strict_types=1);

namespace App\CardVault;

use InvalidArgumentException;

final class DatabaseConfig
{
    private function __construct(
        public readonly string $driver,
        public readonly string $host,
        public readonly int $port,
        public readonly string $name,
        public readonly string $user,
        public readonly string $password,
    ) {
    }

    public static function fromEnvironment(string $prefix = ''): self
    {
        $read = static function (string $key) use ($prefix): string {
            $value = $_ENV[$prefix . $key] ?? $_SERVER[$prefix . $key] ?? null;
            if (!is_string($value) || $value === '') {
                throw new InvalidArgumentException('Missing database setting: ' . $key);
            }
            return $value;
        };
        $host = $read('DB_HOST');
        $name = $read('DB_NAME');
        $port = filter_var($read('DB_PORT'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        if (preg_match('/^[a-zA-Z0-9.-]+$/', $host) !== 1
            || preg_match('/^[a-zA-Z0-9_]+$/', $name) !== 1
            || $port === false) {
            throw new InvalidArgumentException('Invalid host, database name, or port.');
        }
        return new self('mysql', $host, $port, $name, $read('DB_USER'), $read('DB_PASSWORD'));
    }
}
