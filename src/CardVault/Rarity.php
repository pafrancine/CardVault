<?php
declare(strict_types=1);

namespace App\CardVault;

enum Rarity: string
{
    case COMMON = 'common';
    case UNCOMMON = 'uncommon';
    case RARE = 'rare';
    case MYTHIC = 'mythic';

    public const Rarity DEFAULT = self::RARE;

    public static function fromInput(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }

    public function label(): string
    {
        return match ($this) {
            self::COMMON => 'Common',
            self::UNCOMMON => 'Uncommon',
            self::RARE => 'Rare',
            self::MYTHIC => 'Mythic',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::COMMON => 'text-bg-dark',
            self::UNCOMMON => 'text-bg-secondary',
            self::RARE => 'text-bg-warning',
            self::MYTHIC => 'text-bg-danger',
        };
    }
}
