<?php
declare(strict_types=1);

namespace App\CardVault;

use PDO;

abstract class Database
{
    protected PDO $connection;

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
