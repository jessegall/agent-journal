<?php

declare(strict_types=1);

namespace App\Http\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;

/**
 * Finds the route a request leads to, for one that is not routed yet.
 */
final class RouteAhead
{
    /**
     * Whether the request leads to one of the routes chosen.
     *
     * @param  Request  $request
     * @param  Router  $router
     * @param  Closure(Route): bool  $isChosen
     * @return bool
     */
    public static function isAmong(Request $request, Router $router, Closure $isChosen): bool
    {
        $routes = new Collection($router->getRoutes()->getRoutes())->filter($isChosen);

        return $routes->contains(static fn (Route $route): bool => $route->matches($request));
    }
}
