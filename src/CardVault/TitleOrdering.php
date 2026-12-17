<?php
declare(strict_types=1);

namespace App\CardVault;

final class TitleOrdering implements BinderOrdering
{
    public function key(): string
    {
        return 'title';
    }

    public function label(): string
    {
        return 'Title A-Z';
    }

    public function orderBy(): string
    {
        return 'b.title ASC';
    }
}
