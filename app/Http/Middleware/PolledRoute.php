<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * A route a program calls again and again to see whether work waits for it. Its route default says which program does.
 */
final class PolledRoute
{
    /**
     * The route default that marks a route as polled.
     */
    public const string DEFAULT = 'polled';

    /**
     * Polled by what runs in a container, or beside a terminal for its look alone.
     */
    public const string BY_CONTAINER = 'container';

    /**
     * Polled by a terminal, whose calls are counted.
     */
    public const string BY_TERMINAL = 'terminal';

    /**
     * Polled by a terminal and answered only once there is work, so how long it takes says nothing.
     */
    public const string UNTIL_WORK = 'until-work';

    /**
     * Whether the request reached a polled route.
     */
    public static function isReached(Request $request): bool
    {
        return self::markOf($request) !== null;
    }

    /**
     * Whether a terminal polls the route the request reached.
     */
    public static function isOfTerminal(Request $request): bool
    {
        return in_array(self::markOf($request), [self::BY_TERMINAL, self::UNTIL_WORK], true);
    }

    /**
     * Whether the route the request reached is answered only once there is work.
     */
    public static function waitsForWork(Request $request): bool
    {
        return self::markOf($request) === self::UNTIL_WORK;
    }

    /**
     * What the route the request reached says of who polls it; null for a route nobody polls.
     */
    private static function markOf(Request $request): string|null
    {
        $route = $request->route();

        if (! $route instanceof Route) {
            return null;
        }

        return $route->defaults[self::DEFAULT] ?? null;
    }
}
