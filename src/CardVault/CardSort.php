<?php
declare(strict_types=1);

namespace App\CardVault;

enum CardSort: string
{
    case NAME = 'name';
    case VALUE = 'value';
    case PRICE = 'price';
    case NEWEST = 'newest';
    case SET = 'set';

    public const CardSort DEFAULT = self::NAME;

    public static function fromInput(mixed $value): self
    {
        return (is_string($value) ? self::tryFrom($value) : null) ?? self::DEFAULT;
    }

    public function label(): string
    {
        return match ($this) {
            self::NAME => 'Name A-Z',
            self::VALUE => 'Highest value',
            self::PRICE => 'Highest price',
            self::NEWEST => 'Recently added',
            self::SET => 'Set',
        };
    }

    /** The ORDER BY clause the repository uses. Never built from user input directly. */
    public function orderBy(): string
    {
        return match ($this) {
            self::NAME => 'name ASC, set_code ASC',
            self::VALUE => '(quantity * price) DESC, name ASC',
            self::PRICE => 'price DESC, name ASC',
            self::NEWEST => 'created_at DESC, id DESC',
            self::SET => 'set_code ASC, collector_number ASC, name ASC',
        };
    }
}
