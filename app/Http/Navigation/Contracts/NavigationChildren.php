<?php

declare(strict_types=1);

namespace App\Http\Navigation\Contracts;

use App\Http\Navigation\Declarations\NavigationItem;

/**
 * Lists records as the child items of a navigation item; built per request by the container.
 *
 * @deprecated
 */
interface NavigationChildren
{
    /**
     * @return list<NavigationItem>
     */
    public function children(): array;
}
