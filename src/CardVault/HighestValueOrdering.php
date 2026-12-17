<?php
declare(strict_types=1);

namespace App\CardVault;

final class HighestValueOrdering implements BinderOrdering
{
    public function key(): string
    {
        return 'value';
    }

    public function label(): string
    {
        return 'Highest value';
    }

    public function orderBy(): string
    {
        return 'total_value DESC, b.title ASC';
    }
}
