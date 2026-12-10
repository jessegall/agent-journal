<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation;

use App\Deprecated\Http\Navigation\Contracts\AddressRouteMatcher as AddressRoutesContract;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The route a journal address opens, matched by the router against its routes.
 *
 * @deprecated
 */
final readonly class AddressRouteMatcher implements AddressRoutesContract
{
    public function __construct(private Router $router) {}

    /**
     * @return Option<Route>
     */
    public function routeAt(string $address): Option
    {
        $request = Request::create($address);
        $matching = array_filter($this->routesInOrder(), fn (Route $route) => $route->matches($request));

        if (! $this->hasMatchingRoutes($matching)) {
            return None::create();
        }

        return new Some($this->boundCopyOf(reset($matching), $request));
    }

    /**
     * The GET routes in the order the router tries them, the fallback last.
     *
     * @return list<Route>
     */
    private function routesInOrder(): array
    {
        $routes = $this->router->getRoutes()->get(Request::METHOD_GET);
        $fallbacks = array_filter($routes, fn (Route $route) => $route->isFallback);
        $others = collect($routes)->reject(fn (Route $route) => $route->isFallback)->all();

        return [
            ...array_values($others),
            ...array_values($fallbacks),
        ];
    }

    /**
     * The route bound to the address as a copy: the router's own route stays bound to the request it serves, which a
     * lookup of another address must never change.
     */
    private function boundCopyOf(Route $route, Request $request): Route
    {
        $copy = clone $route;
        $copy->bind($request);

        return $copy;
    }

    /** @phpstan-assert-if-true !array{} $matching */
    private function hasMatchingRoutes(mixed $matching): bool
    {
        return $matching !== [];
    }
}
