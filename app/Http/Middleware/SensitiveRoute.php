<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;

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

        return $route === null || ($route->defaults[self::DEFAULT] ?? false) === true;
    }
}
