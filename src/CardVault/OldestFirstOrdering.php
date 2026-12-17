<?php
declare(strict_types=1);

namespace App\CardVault;

final class OldestFirstOrdering implements BinderOrdering
{
    public function key(): string
    {
        return 'oldest';
    }

    public function label(): string
    {
        return 'Oldest';
    }

    public function orderBy(): string
    {
        return 'b.created_at ASC, b.id ASC';
    }
}
