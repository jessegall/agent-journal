<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Http\Controllers\OpenChildCardController;
use App\Http\Controllers\RenderPageController;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Finds pages that share an address or a name, which the router would let replace each other without a word.
 */
final readonly class PageClashReader
{
    public function __construct(
        private Router $router,
        private PageRouteReader $reader,
    ) {}

    /**
     * One line for each address or name that two pages, or a page and a controller, both take.
     *
     * @param  list<class-string>  $pages  the pages and cards
     * @return list<string>
     */
    public function clashesOf(array $pages): array
    {
        $addresses = [];
        $names = [];

        foreach ($this->controllerRoutes() as $route) {
            $addresses[self::shapeOf($route->uri())][] = $route->getActionName();
        }

        foreach ($pages as $page) {
            $route = $this->reader->routeOf($page);

            $addresses[self::shapeOf($route->path)][] = $page;

            $names[$route->name][] = $page;
        }

        return [...self::linesOf('address', $addresses), ...self::linesOf('name', $names)];
    }

    /**
     * The routes of GET requests that no page or card has.
     *
     * @return list<Route>
     */
    private function controllerRoutes(): array
    {
        $routes = $this->router->getRoutes()->get('GET');

        return array_values(array_filter(
            $routes,
            static fn (Route $route): bool => ! in_array(
                $route->getActionName(),
                [RenderPageController::class, OpenChildCardController::class],
                true,
            ),
        ));
    }

    /**
     * The address with its parameters left open, so two names for one place count as one.
     */
    private static function shapeOf(string $path): string
    {
        return '/'.trim((string) preg_replace('/\{[^}]*\}/', '{}', $path), '/');
    }

    /**
     * @param  string  $type  what is shared
     * @param  array<string, list<string>>  $takers
     * @return list<string>
     */
    private static function linesOf(string $type, array $takers): array
    {
        $shared = array_filter($takers, static fn (array $pages): bool => count($pages) > 1);

        return array_map(
            static fn (string $value, array $pages): string => __('core.screens.page_clash.lines_of', [
                'type' => $type,
                'value' => $value,
                '_value' => implode(', ', $pages),
            ]),
            array_keys($shared),
            $shared,
        );
    }
}
