<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use App\Deprecated\Http\Navigation\Declarations\NavigationItem;

/**
 * A domain that puts items in the sidebar, each opening one of its own pages or holding child items.
 *
 * @deprecated
 */
interface NavigationProvider
{
    /**
     * @return list<NavigationItem>
     */
    public function navigation(): array;
}
