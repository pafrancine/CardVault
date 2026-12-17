<?php
declare(strict_types=1);

namespace App\CardVault;

/**
 * A way of ordering the binder list. Application::run picks one from the
 * sort query value; the repository only asks it for the ORDER BY clause and
 * never checks which class it was given.
 */
interface BinderOrdering
{
    public function key(): string;

    public function label(): string;

    public function orderBy(): string;
}
