<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Middleware\CloseMissingPanel;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Attributes\SharedTab;
use App\Http\Screens\Exceptions\ScreenRefused;

/**
 * Reads the route a page opens at: the one it declares, or for a child screen its parent page's address with its key.
 */
final readonly class PageRouteReader
{
    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * The page's route.
     *
     * @param  class-string  $page
     * @return Route
     *
     * @throws ScreenRefused when the page neither declares a route nor stands beside a page that does
     */
    public function routeOf(string $page): Route
    {
        $route = $this->reflectors->make($page)->findAttribute(Route::class);

        return $route->getOrCall(fn (): Route => $this->childRouteOf($page));
    }

    /**
     * The route of a child screen, behind the address of the page it opens beside.
     *
     * @param  class-string  $page
     * @return Route
     */
    private function childRouteOf(string $page): Route
    {
        $reflector = $this->reflectors->make($page);

        $isChild = $reflector->hasAttribute(ChildScreen::class) || $reflector->hasAttribute(SharedTab::class);

        if (! $isChild) {
            throw ScreenRefused::withoutRoute($page);
        }

        foreach ($reflector->inheritedAttributes(ParentPage::class) as $parent) {
            $route = $this->routeOf($parent->page);
            $address = $reflector->findAttribute(ChildAddress::class);

            $path = $address->map(self::pathOf(...))->getOrCall(static fn (): string => ChildScreen::of($page)->key);
            $name = $address->map(self::nameOf(...))->getOrCall(static fn (): string => ChildScreen::of($page)->route);

            $closing = $address->map(static fn (): string => CloseMissingPanel::class.":{$route->name}");

            return new Route("{$route->path}/{$path}", $name, [...$route->middleware, ...$closing]);
        }

        throw ScreenRefused::withoutRoute($page);
    }

    /**
     * The path the attribute names behind the parent's address.
     */
    private static function pathOf(ChildAddress $address): string
    {
        return $address->path;
    }

    /**
     * The name of the route the attribute gives.
     */
    private static function nameOf(ChildAddress $address): string
    {
        return $address->name;
    }
}
