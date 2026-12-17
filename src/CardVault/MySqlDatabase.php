<?php
declare(strict_types=1);

namespace App\CardVault;

use PDO;
use RuntimeException;

final class MySqlDatabase extends Database
{
    public function __construct(DatabaseConfig $config)
    {
        if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('The web PHP runtime needs pdo_mysql.');
        }
        $dsn = 'mysql:host=' . $config->host . ';port=' . $config->port
            . ';dbname=' . $config->name . ';charset=utf8mb4';
        $this->connection = new PDO($dsn, $config->user, $config->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
