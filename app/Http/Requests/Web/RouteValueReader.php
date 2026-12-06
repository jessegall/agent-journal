<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\Web\Exceptions\RouteValueMissing;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Reads a value of the route a request came in on.
 */
final class RouteValueReader
{
    /**
     * The route's value of the parameter; a route without one means the request is used on a route it was not written
     * for, so it throws.
     */
    public static function textOf(Request $request, string $parameter): string
    {
        $value = $request->route($parameter);

        if (is_string($value)) {
            return $value;
        }

        throw new RouteValueMissing($parameter, self::routeNameOf($request));
    }

    /**
     * The name of the route the request reached; empty when it reached none or one without a name.
     */
    private static function routeNameOf(Request $request): string
    {
        $route = $request->route();

        if (! $route instanceof Route) {
            return '';
        }

        return (string) $route->getName();
    }
}
