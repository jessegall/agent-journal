<?php

declare(strict_types=1);

namespace App\Http\Navigation\Declarations;

use App\Http\Navigation\Contracts\MenuProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Contracts\SidebarGroupProvider;
use App\Records\Contracts\TypeProvider;

/**
 * @deprecated
 */
final readonly class DomainClientProvider implements MenuProvider, NavigationProvider, SidebarGroupProvider, TypeProvider
{
    private NavigationProvider|null $navigation;

    private SidebarGroupProvider|null $sidebar;

    private MenuProvider|null $menu;

    private TypeProvider|null $types;

    public function __construct(object $domain)
    {
        $this->navigation = $domain instanceof NavigationProvider ? $domain : null;
        $this->sidebar = $domain instanceof SidebarGroupProvider ? $domain : null;
        $this->menu = $domain instanceof MenuProvider ? $domain : null;
        $this->types = $domain instanceof TypeProvider ? $domain : null;
    }

    /** @return list<NavigationItem> */
    public function navigation(): array
    {
        if ($this->navigation === null) {
            return [];
        }

        return $this->navigation->navigation();
    }

    /** @return list<SidebarGroup> */
    public function sidebarGroups(): array
    {
        if ($this->sidebar === null) {
            return [];
        }

        return $this->sidebar->sidebarGroups();
    }

    /** @return list<Menu> */
    public function menus(): array
    {
        if ($this->menu === null) {
            return [];
        }

        return $this->menu->menus();
    }

    /** @return list<MenuItem> */
    public function menuItems(): array
    {
        if ($this->menu === null) {
            return [];
        }

        return $this->menu->menuItems();
    }

    /** @return list<class-string> */
    public function types(): array
    {
        if ($this->types === null) {
            return [];
        }

        return $this->types->types();
    }
}
