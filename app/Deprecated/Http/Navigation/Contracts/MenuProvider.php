<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use App\Deprecated\Http\Navigation\Declarations\Menu;
use App\Deprecated\Http\Navigation\Declarations\MenuItem;

/**
 * A domain that owns menus other domains may join, or puts items in menus, its own or another's.
 *
 * @deprecated
 */
interface MenuProvider
{
    /**
     * @return list<Menu>
     */
    public function menus(): array;

    /**
     * @return list<MenuItem>
     */
    public function menuItems(): array;
}
