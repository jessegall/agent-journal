<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;

/**
 * Whether a request reached a route marked sensitive, one that carries a credential or a sign-in handoff; a request
 * that reached no route counts as sensitive, as nothing says what it carries.
 */
final class SensitiveRoute
{
    /**
     * The route default that marks a route as sensitive.
     */
    public const string DEFAULT = 'sensitive';

    /**
     * Whether the request reached a sensitive route, or none.
     */
    public static function isSensitive(Request $request): bool
    {
        $route = $request->route();

        return $route === null || self::isMarked($route);
    }

    /**
     * Whether the request leads to a sensitive route, for a request that is not routed yet.
     */
    public static function isAheadOf(Request $request, Router $router): bool
    {
        $sensitive = new Collection($router->getRoutes()->getRoutes())->filter(self::isMarked(...));

        return $sensitive->contains(static fn (Route $route): bool => $route->matches($request));
    }

    /**
     * Whether the route is marked sensitive.
     */
    private static function isMarked(Route $route): bool
    {
        return isset($route->defaults[self::DEFAULT]);
    }
}
