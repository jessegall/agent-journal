<?php

declare(strict_types=1);

namespace App\Http\Navigation\Support;

use App\Http\Navigation\Contracts\RecordMenus as RecordMenusContract;
use App\Http\Navigation\Layout\Data\LayoutMenuData;
use App\Http\Navigation\Layout\Data\LayoutMenuGroupData;
use App\Http\Navigation\Layout\Data\LayoutMenuItemData;
use App\Settings\Enums\ActionMethod;
use App\Support\ClientDeclarations;
use App\Support\Declarations\RegisteredMenu;
use App\Support\Declarations\RegisteredMenuItem;
use App\Support\VisibilityCheckRunner;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Spatie\LaravelData\Optional;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

/**
 * Builds a menu for the actor of this request: the items of every installed domain whose domain and target are on and
 * whose checks allow the actor, each bound to the record given, in groups ordered by their lowest position then key,
 * and items by position then full key, so install order never shows; a group left with no item is dropped.
 */
final readonly class RecordMenus implements RecordMenusContract
{
    public function __construct(
        private ClientDeclarations $declarations,
        private VisibilityCheckRunner $visibility,
        private ClientOwnerAvailability $owners,
        private UrlGenerator $urls,
        private Router $router,
    ) {}

    public function onRecord(string $menuKey, string $record): LayoutMenuData
    {
        $menu = $this->declarations->menu($menuKey);

        return $this->menuOf($menu, [(string) $menu->recordParameter => $record]);
    }

    public function general(string $menuKey): LayoutMenuData
    {
        return $this->menuOf($this->declarations->menu($menuKey), []);
    }

    /**
     * @param  array<string, string>  $routeValues
     */
    private function menuOf(RegisteredMenu $menu, array $routeValues): LayoutMenuData
    {
        $grouped = [];

        foreach ($this->declarations->menuItems($menu->key) as $item) {
            if ($this->isVisible($item)) {
                $grouped[$item->menuItem->group][] = $item;
            }
        }

        $grouped = array_map(fn (array $items) => self::inOrder($items), $grouped);
        $itemsByGroup = $grouped;

        uksort($grouped, fn (int|string $one, int|string $other) => [
            $itemsByGroup[$one][0]->menuItem->position,
            (string) $one,
        ] <=> [
            $itemsByGroup[$other][0]->menuItem->position,
            (string) $other,
        ]);

        $groupKeys = array_keys($grouped);

        $groups = array_map(
            fn (int|string $group) => $this->groupData($group, $grouped[$group], $routeValues),
            $groupKeys,
        );

        return LayoutMenuData::build()
            ->key($menu->key)
            ->label($menu->label)
            ->groups($groups)
            ->finish();
    }

    /**
     * @param  list<RegisteredMenuItem>  $items
     * @param  array<string, string>  $routeValues
     */
    private function groupData(int|string $group, array $items, array $routeValues): LayoutMenuGroupData
    {
        $itemData = array_map(fn (RegisteredMenuItem $item) => $this->itemData($item, $routeValues), $items);

        return LayoutMenuGroupData::build()->key((string) $group)->items($itemData)->finish();
    }

    /**
     * The items of one group by their position, then their key.
     *
     * @param  list<RegisteredMenuItem>  $items
     * @return list<RegisteredMenuItem>
     */
    private static function inOrder(array $items): array
    {
        usort($items, fn (RegisteredMenuItem $one, RegisteredMenuItem $other) => [
            $one->menuItem->position,
            $one->key,
        ] <=> [
            $other->menuItem->position,
            $other->key,
        ]);

        return $items;
    }

    /**
     * @param  array<string, string>  $routeValues
     */
    private function itemData(RegisteredMenuItem $item, array $routeValues): LayoutMenuItemData
    {
        $route = $this->routeNamed($item->menuItem->route);
        $url = $this->urls->toRoute($route, $routeValues, false);
        $query = $item->menuItem->query;

        return LayoutMenuItemData::build()
            ->key($item->key)
            ->label($item->menuItem->label)
            ->href($this->urlWithQuery($query, $url))
            ->method(ActionMethod::from($route->methods()[0]))
            ->icon($item->menuItem->icon ?? Optional::create())
            ->finish();
    }

    /**
     * The route a menu item names; its first method is the one the item sends, GET for a page.
     */
    private function routeNamed(string $name): Route
    {
        return $this->router->getRoutes()->getByName($name)
            ?? throw new RouteNotFoundException("Route [{$name}] not defined.");
    }

    private function isVisible(RegisteredMenuItem $item): bool
    {
        return $this->owners->isAvailable($item->owner)
            && $this->owners->isAvailable($item->menu->owner)
            && $this->visibility->allow($item->visibilityChecks());
    }

    /**
     * @param  array<string, string>  $query
     */
    private function urlWithQuery(array $query, string $url): string
    {
        if ($query === []) {
            return $url;
        }

        return $url.'?'.http_build_query($query);
    }
}
