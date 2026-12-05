<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Declarations\Menu;
use App\Http\Navigation\Declarations\MenuItem;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Declarations\SidebarGroup;
use App\Http\Navigation\Exceptions\InvalidNavigationDeclaration;
use App\Support\Declarations\RegisteredLoader;
use App\Support\Declarations\RegisteredMenu;
use App\Support\Declarations\RegisteredMenuItem;
use App\Support\Declarations\RegisteredNavigation;
use App\Support\Declarations\RegisteredSidebarGroup;
use App\Support\Exceptions\ClientDeclarationMissing;
use App\Support\Exceptions\ClientKeyRepeated;
use PhpOption\Option;

/**
 * The loaders, menus and navigation of every installed domain, checked together once at start-up
 * and never changed after. It holds class names and paths only; readers and checks are built per request by whoever
 * uses them.
 */
final readonly class ClientDeclarations
{
    /**
     * @param  list<RegisteredNavigation>  $navigation  the root items
     * @param  list<DomainClient>  $owners  every domain, also one that declares nothing
     * @param  array<string, RegisteredSidebarGroup>  $sidebarGroups  by full key
     * @param  array<string, RegisteredMenu>  $menus  by full key
     * @param  array<string, list<RegisteredMenuItem>>  $menuItems  the items of each menu, by the menu's full key
     * @param  array<string, RegisteredLoader>  $loaders  by full key
     */
    private function __construct(
        private array $navigation,
        private array $owners,
        private array $sidebarGroups,
        private array $menus,
        private array $menuItems,
        private array $loaders,
    ) {}

    /**
     * @param  list<DomainClient>  $domains
     */
    public static function check(array $domains): self
    {
        $sidebarGroups = [];
        $menus = [];

        foreach ($domains as $owner) {
            $groupKeys = array_map(fn (SidebarGroup $group) => $group->key, $owner->sidebarGroups);
            self::assertUniqueKeys($owner, 'sidebar group', $groupKeys);

            foreach ($owner->sidebarGroups as $group) {
                $registeredGroup = RegisteredSidebarGroup::of($owner, $group);
                $sidebarGroups[$registeredGroup->key] = $registeredGroup;
            }

            self::assertUniqueKeys($owner, 'menu', array_map(fn (Menu $menu) => $menu->key, $owner->menus));

            foreach ($owner->menus as $menu) {
                $registeredMenu = RegisteredMenu::of($owner, $menu);
                $menus[$registeredMenu->key] = $registeredMenu;
            }
        }

        $navigation = self::navigationOf($domains, $sidebarGroups);

        return self::assemble($domains, $navigation, $sidebarGroups, $menus);
    }

    /**
     * Every page and shell loader of the installed owners; whether an owner is switched on is asked per call.
     *
     * @return list<RegisteredLoader>
     */
    public function loaders(): array
    {
        return array_values($this->loaders);
    }

    /**
     * The loader with the given full key, when one is declared; for a key that comes from a request.
     *
     * @return Option<RegisteredLoader>
     */
    public function loader(string $key): Option
    {
        return Option::fromArraysValue($this->loaders, $key);
    }

    /**
     * @return list<RegisteredNavigation>
     */
    public function navigation(): array
    {
        return $this->navigation;
    }

    /**
     * The menu with the given full key, as checked at start-up.
     */
    public function menu(string $key): RegisteredMenu
    {
        return $this->menus[$key] ?? throw ClientDeclarationMissing::for($key);
    }

    /**
     * The installed record menu with the given full key, or none for a key no domain declares or a menu of no record.
     */
    public function findRecordMenu(string $key): RegisteredMenu|null
    {
        $menu = $this->menus[$key] ?? null;

        if ($menu?->recordParameter === null) {
            return null;
        }

        return $menu;
    }

    /**
     * Every menu the installed domains declare, as checked at start-up.
     *
     * @return list<RegisteredMenu>
     */
    public function menus(): array
    {
        return array_values($this->menus);
    }

    /**
     * The items every installed domain puts in the menu with the given full key, in no particular order.
     *
     * @return list<RegisteredMenuItem>
     */
    public function menuItems(string $menuKey): array
    {
        return Option::fromArraysValue($this->menuItems, $menuKey)->getOrElse([]);
    }

    /**
     * The sidebar group with the given full key, which every grouped root item names, as checked at start-up.
     */
    public function sidebarGroup(string $key): RegisteredSidebarGroup
    {
        return $this->sidebarGroups[$key] ?? throw ClientDeclarationMissing::for($key);
    }

    /**
     * @return list<DomainClient>
     */
    public function owners(): array
    {
        return $this->owners;
    }

    /**
     * Checks the items a children reader returned for a parent the same way as declared items: as children, under the
     * parent's domain, opening that domain's pages. A key met twice is the navigation index's to drop, per request.
     *
     * @param  list<NavigationItem>  $navigationItems
     * @return list<RegisteredNavigation>
     */
    public function childrenOf(RegisteredNavigation $parent, array $navigationItems): array
    {
        foreach ($navigationItems as $navigationItem) {
            if ($navigationItem->group !== null || $navigationItem->isAtBottom) {
                throw InvalidNavigationDeclaration::rootOnlyOnChild($parent->key, $navigationItem->key);
            }
        }

        return array_map(
            fn (NavigationItem $navigationItem) => RegisteredNavigation::of($parent->owner, $navigationItem),
            $navigationItems,
        );
    }

    /**
     * Every domain's menu items, checked against the menus, grouped by the menu each joins.
     *
     * @param  list<DomainClient>  $domains
     * @param  array<string, RegisteredMenu>  $menus
     * @return array<string, list<RegisteredMenuItem>>
     */
    private static function menuItemsOf(array $domains, array $menus): array
    {
        $items = [];
        $installed = array_map(fn (DomainClient $owner) => $owner->name, $domains);

        foreach ($domains as $owner) {
            $itemKeys = array_map(fn (MenuItem $item) => $item->key, $owner->menuItems);
            self::assertUniqueKeys($owner, 'menu item', $itemKeys);

            foreach ($owner->menuItems as $item) {
                if ($item->optionalOwner !== null && ! in_array($item->optionalOwner, $installed, true)) {
                    continue;
                }

                $registered = RegisteredMenuItem::of($owner, $item, $menus);
                $items[$registered->menu->key][] = $registered;
            }
        }

        return $items;
    }

    /**
     * Every owner's loaders, each guarded by its own check.
     *
     * @param  list<DomainClient>  $domains
     * @return array<string, RegisteredLoader>
     */
    private static function loadersOf(array $domains): array
    {
        $loaders = [];

        foreach ($domains as $owner) {
            self::assertUniqueKeys($owner, 'loader', array_map(fn (Loader $loader) => $loader->name, $owner->loaders));

            foreach ($owner->loaders as $loader) {
                $registered = RegisteredLoader::of($owner, $loader);
                $loaders[$registered->key] = $registered;
            }
        }

        return $loaders;
    }

    /**
     * @param  list<string>  $keys
     */
    private static function assertUniqueKeys(DomainClient $owner, string $type, array $keys): void
    {
        foreach (array_count_values($keys) as $key => $count) {
            if ($count > 1) {
                throw ClientKeyRepeated::inDomain($owner->name, $type, (string) $key);
            }
        }
    }

    /**
     * Refuses two loaders whose flat browser prop names come out the same once dots and dashes become underscores.
     */
    private function refuseRepeatedReplyKeys(): void
    {
        $seen = [];

        foreach ($this->loaders as $loader) {
            if (array_key_exists($loader->replyKey, $seen)) {
                throw ClientKeyRepeated::replyKey($loader->replyKey, $seen[$loader->replyKey], $loader->key);
            }

            $seen[$loader->replyKey] = $loader->key;
        }
    }

    /**
     * @param  list<DomainClient>  $domains
     * @param  array<string, RegisteredSidebarGroup>  $sidebarGroups
     * @return list<RegisteredNavigation>
     */
    private static function navigationOf(array $domains, array $sidebarGroups): array
    {
        $navigation = [];

        foreach ($domains as $owner) {
            $roots = array_map(
                fn (NavigationItem $navigationItem) => RegisteredNavigation::of($owner, $navigationItem),
                $owner->navigation,
            );

            $rootKeys = array_map(fn (RegisteredNavigation $root) => $root->keys(), $roots);
            $navigationKeys = array_merge([], ...$rootKeys);
            self::assertUniqueKeys($owner, 'navigation', $navigationKeys);

            foreach ($roots as $root) {
                $group = $root->navigationItem->group;

                if ($group !== null && ! array_key_exists($group, $sidebarGroups)) {
                    throw InvalidNavigationDeclaration::groupMissing($root->key, $group);
                }
            }

            $navigation = [
                ...$navigation,
                ...$roots,
            ];
        }

        return $navigation;
    }

    /**
     * @param  list<DomainClient>  $domains
     * @param  list<RegisteredNavigation>  $navigation
     * @param  array<string, RegisteredSidebarGroup>  $sidebarGroups
     * @param  array<string, RegisteredMenu>  $menus
     */
    private static function assemble(array $domains, array $navigation, array $sidebarGroups, array $menus): self
    {
        $menuItems = self::menuItemsOf($domains, $menus);
        $loaders = self::loadersOf($domains);

        $declarations = new self(
            $navigation,
            $domains,
            $sidebarGroups,
            $menus,
            $menuItems,
            $loaders,
        );

        $declarations->refuseRepeatedReplyKeys();

        return $declarations;
    }
}
