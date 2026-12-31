<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Domains\RoutedPage;

/**
 * The pages as one viewer sees them.
 */
interface ViewerPages
{
    /**
     * Whether the viewer sees the page; false also closes every page under its address. Never asked of an owner.
     */
    public function sees(RoutedPage $page): bool;

    /**
     * Whether a page the viewer sees also stands in their menu, an owner's too; false leaves it open by its address and
     * in the search.
     */
    public function showsInMenu(RoutedPage $page): bool;
}
