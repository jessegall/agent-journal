<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Web;

use App\Deprecated\Http\Requests\Web\Exceptions\RouteValueMissing;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Reads a value of the route a request came in on.
 *
 * @deprecated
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

        if (self::isValueText($value)) {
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

        if (! self::isRoute($route)) {
            return '';
        }

        return (string) $route->getName();
    }

    /** @phpstan-assert-if-true string $value */
    private static function isValueText(mixed $value): bool
    {
        return is_string($value);
    }

    /** @phpstan-assert-if-true Route $route */
    private static function isRoute(mixed $route): bool
    {
        return $route instanceof Route;
    }
}
