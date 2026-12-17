<?php
declare(strict_types=1);

namespace App\CardVault;

enum CardCondition: string
{
    case NEAR_MINT = 'NM';
    case LIGHTLY_PLAYED = 'LP';
    case MODERATELY_PLAYED = 'MP';
    case HEAVILY_PLAYED = 'HP';
    case DAMAGED = 'DMG';

    public const CardCondition DEFAULT = self::NEAR_MINT;

    public static function fromInput(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }

    public function label(): string
    {
        return match ($this) {
            self::NEAR_MINT => 'Near Mint',
            self::LIGHTLY_PLAYED => 'Lightly Played',
            self::MODERATELY_PLAYED => 'Moderately Played',
            self::HEAVILY_PLAYED => 'Heavily Played',
            self::DAMAGED => 'Damaged',
        };
    }
}
