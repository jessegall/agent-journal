<?php

declare(strict_types=1);

namespace App\Http\Navigation\Contracts;

use App\Http\Navigation\Declarations\SidebarGroup;

/**
 * A domain that owns sidebar groups, which root navigation items of any domain may join by the group's full key.
 *
 * @deprecated
 */
interface SidebarGroupProvider
{
    /**
     * @return list<SidebarGroup>
     */
    public function sidebarGroups(): array;
}
