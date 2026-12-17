<?php
declare(strict_types=1);

namespace App\CardVault;

final class Paginator
{
    public readonly int $page;
    public readonly int $pages;

    public function __construct(
        public readonly int $total,
        public readonly int $perPage,
        int $page,
    ) {
        $this->pages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->page = max(1, min($page, $this->pages));
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->pages;
    }

    public function needsPagination(): bool
    {
        return $this->pages > 1;
    }

    public function firstItem(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function lastItem(): int
    {
        return min($this->total, $this->offset() + $this->perPage);
    }

    /** @return list<int|null> page numbers to link; null marks a gap */
    public function window(): array
    {
        $numbers = [];
        for ($p = 1; $p <= $this->pages; $p++) {
            if ($p === 1 || $p === $this->pages || abs($p - $this->page) <= 2) {
                $numbers[] = $p;
            } elseif (end($numbers) !== null) {
                $numbers[] = null;
            }
        }
        return $numbers;
    }
}
