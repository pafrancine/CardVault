<?php
declare(strict_types=1);

namespace App\CardVault;

final class MySqlDatabaseFactory extends DatabaseFactory
{
    public function createDatabase(): Database
    {
        return new MySqlDatabase($this->config);
    }
}
