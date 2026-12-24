<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Support\RouteAhead;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * A route a program calls with a key of its own, never a page. It leaves out what only a browser sends back: the check
 * on forged requests, and mostly its cookies and session too, so no call starts and saves a session.
 */
final class MachineRoute
{
    /**
     * The middleware of a browser's cookies and session.
     *
     * @var list<class-string>
     */
    public const array BROWSER_MIDDLEWARE = [
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
    ];

    /**
     * Whether the request reached such a route.
     */
    public static function isReached(Request $request): bool
    {
        $route = $request->route();

        return $route instanceof Route && self::isForProgram($route);
    }

    /**
     * Whether the request leads to such a route, for a request that is not routed yet.
     */
    public static function isAheadOf(Request $request, Router $router): bool
    {
        return RouteAhead::isAmong($request, $router, self::isForProgram(...));
    }

    /**
     * Whether a program calls the route: a page could not post to one without the check on forged requests.
     */
    private static function isForProgram(Route $route): bool
    {
        return in_array(PreventRequestForgery::class, $route->excludedMiddleware(), true);
    }
}
