<?php
declare(strict_types=1);

namespace App\CardVault;

final class RequestInput
{
    public static function positiveId(mixed $value): ?int
    {
        if (!is_string($value)
            || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        return $id === false ? null : $id;
    }

    /** A page number: anything that is not a positive integer means page 1. */
    public static function page(mixed $value): int
    {
        return self::positiveId($value) ?? 1;
    }

    /** Form fields arrive as strings; anything else (arrays, null) is treated as blank. */
    public static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    public static function wholeNumber(string $text, int $min, int $max): ?int
    {
        if (preg_match('/^(?:0|[1-9][0-9]*)$/D', $text) !== 1) {
            return null;
        }
        $value = filter_var($text, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        return $value === false ? null : $value;
    }

    /** A dollar amount such as 12 or 12.50 (up to two decimals, no sign). */
    public static function money(string $text): ?float
    {
        $clean = str_replace(['$', ','], '', $text);
        if (preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D', $clean) !== 1) {
            return null;
        }
        return (float) $clean;
    }
}
