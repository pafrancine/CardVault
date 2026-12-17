<?php
declare(strict_types=1);

namespace App\CardVault;

final class NewestFirstOrdering implements BinderOrdering
{
    public function key(): string
    {
        return 'newest';
    }

    public function label(): string
    {
        return 'Newest';
    }

    public function orderBy(): string
    {
        return 'b.created_at DESC, b.id DESC';
    }
}
