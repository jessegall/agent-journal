<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Contracts\RouteWall;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Finds the wall of the address a request reached or leads to.
 */
final class WalledRoute
{
    /**
     * The route default that names the wall of a route.
     */
    public const string DEFAULT = 'wall';

    /**
     * The wall of the route the request reached, or of the one its path leads to when it was answered before that.
     *
     * @param  Request  $request
     * @param  Router  $router
     * @return Option<class-string<RouteWall>>
     */
    public static function wallOf(Request $request, Router $router): Option
    {
        $reached = $request->route();

        if ($reached instanceof Route) {
            return self::wallNamedBy($reached);
        }

        foreach ($router->getRoutes()->getRoutes() as $route) {
            if (isset($route->defaults[self::DEFAULT]) && $route->matches($request, includingMethod: false)) {
                return self::wallNamedBy($route);
            }
        }

        return new None();
    }

    /**
     * Whether the request reached a walled route.
     */
    public static function isReached(Request $request): bool
    {
        $route = $request->route();

        return $route instanceof Route && self::wallNamedBy($route)->isDefined();
    }

    /**
     * @param  Route  $route
     * @return Option<class-string<RouteWall>>
     */
    private static function wallNamedBy(Route $route): Option
    {
        if (isset($route->defaults[self::DEFAULT])) {
            return new Some($route->defaults[self::DEFAULT]);
        }

        return new None();
    }
}
