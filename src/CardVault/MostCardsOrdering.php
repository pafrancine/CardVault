<?php
declare(strict_types=1);

namespace App\CardVault;

final class MostCardsOrdering implements BinderOrdering
{
    public function key(): string
    {
        return 'cards';
    }

    public function label(): string
    {
        return 'Most cards';
    }

    public function orderBy(): string
    {
        return 'card_count DESC, b.title ASC';
    }
}
