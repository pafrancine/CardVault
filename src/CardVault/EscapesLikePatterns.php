<?php
declare(strict_types=1);

namespace App\CardVault;

/**
 * Shared by the repositories that search with LIKE: stops % and _ typed by a
 * user from acting as wildcards.
 */
trait EscapesLikePatterns
{
    protected function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    protected function containsPattern(string $value): string
    {
        return '%' . $this->escapeLike($value) . '%';
    }
}
