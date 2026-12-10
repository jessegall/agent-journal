<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\Navigation\Support\NavigationBuilder;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Deprecated\Support\Declarations\RegisteredNavigation;
use Illuminate\Routing\Router;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * Every navigation item of the installed domains opens a route that exists, and its values fill that route's
 * parameters exactly; every menu item names a route its menu's record fills.
 */
#[TestsMachinery(NavigationBuilder::class)]
final class NavigationBuilderRecordsRoutesTest extends TestCase
{
    public function test_every_item_opens_a_route_its_values_fill(): void
    {
        $router = $this->app->make(Router::class);
        $faults = [];

        foreach ($this->itemsOf($this->app->make(ClientDeclarationSet::class)->navigation()) as $item) {
            if ($item->routeName === null) {
                continue;
            }

            $route = $router->getRoutes()->getByName($item->routeName);

            if ($route === null) {
                $faults[] = "{$item->key} opens {$item->routeName}, which no route is named";

                continue;
            }

            $given = array_keys($item->navigationItem->routeValues);
            $wanted = $route->parameterNames();
            sort($given);
            sort($wanted);

            if ($given !== $wanted) {
                $faults[] = "{$item->key} gives ".implode(',', $given).' to '.$item->routeName.', which takes '
                    .implode(',', $wanted);
            }
        }

        $this->assertSame([], $faults);
    }

    public function test_every_menu_item_names_a_route_its_menus_record_fills(): void
    {
        $router = $this->app->make(Router::class);
        $faults = [];

        $declarations = $this->app->make(ClientDeclarationSet::class);

        foreach ($declarations->menus() as $menu) {
            foreach ($declarations->menuItems($menu->key) as $item) {
                if ($item->menuItem->route === null) {
                    continue;
                }

                $route = $router->getRoutes()->getByName($item->menuItem->route);

                if ($route === null || $route->parameterNames() !== $menu->parameters()) {
                    $faults[] = "{$item->key} names {$item->menuItem->route}, which its menu's record does not fill";
                }
            }
        }

        $this->assertSame([], $faults);
    }

    /**
     * Each item with its static children, in order.
     *
     * @param  list<RegisteredNavigation>  $items
     * @return list<RegisteredNavigation>
     */
    private function itemsOf(array $items): array
    {
        $all = [];

        foreach ($items as $item) {
            $all[] = $item;
            array_push($all, ...$this->itemsOf($item->children));
        }

        return $all;
    }
}
