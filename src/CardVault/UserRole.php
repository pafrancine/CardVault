<?php
declare(strict_types=1);

namespace App\CardVault;

enum UserRole: string
{
    case USER = 'user';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::USER => 'Collector',
            self::ADMIN => 'Administrator',
        };
    }
}
