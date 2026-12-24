<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\RouteAhead;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * A route the tools of the journal are called on. A tool may wait as long as its work takes, and one that is refused
 * fails for its agent.
 */
final class ToolRoute
{
    /**
     * The route default that marks a route as one of the tools.
     */
    public const string DEFAULT = 'tools';

    /**
     * Whether the request reached such a route.
     */
    public static function isReached(Request $request): bool
    {
        $route = $request->route();

        return $route instanceof Route && self::isMarked($route);
    }

    /**
     * Whether the request leads to such a route, for a request that is not routed yet.
     */
    public static function isAheadOf(Request $request, Router $router): bool
    {
        return RouteAhead::isAmong($request, $router, self::isMarked(...));
    }

    /**
     * Whether the route is marked as one of the tools.
     */
    private static function isMarked(Route $route): bool
    {
        return isset($route->defaults[self::DEFAULT]);
    }
}
