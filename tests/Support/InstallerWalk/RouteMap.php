<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use Illuminate\Filesystem\Filesystem;

/**
 * The route found to each screen, kept in one temporary file across runs and changes of the installer, so a later run
 * starts each screen's moves without searching for the screen again; a route that no longer leads to its screen is
 * forgotten and searched for anew.
 */
final class RouteMap
{
    private static string|null $path = null;

    /**
     * The route kept for the screen; none when no run of this installer found one yet.
     */
    public static function routeTo(string $screen): InstallerRoute|null
    {
        $kept = self::read()[$screen] ?? null;

        if ($kept === null) {
            return null;
        }

        return self::routeOf($kept);
    }

    /**
     * Keeps the route for the screen, unless a route with fewer moves is kept already.
     */
    public static function keep(string $screen, InstallerRoute $route): void
    {
        $routes = self::read();
        $kept = $routes[$screen] ?? null;

        if ($kept !== null && count($kept['overrides']) <= count($route->overrides)) {
            return;
        }

        $routes[$screen] = self::valuesOf($route);

        new Filesystem()->put(self::path(), (string) json_encode($routes, JSON_PRETTY_PRINT));
    }

    /**
     * Forgets the route kept for the screen, which no longer leads there.
     */
    public static function forget(string $screen): void
    {
        $routes = self::read();

        unset($routes[$screen]);

        new Filesystem()->put(self::path(), (string) json_encode($routes, JSON_PRETTY_PRINT));
    }

    /**
     * Every kept route by its screen.
     *
     * @return array<string, array{world: string, overrides: list<array{screen: string, move: string, waitsForHold: bool}>}>
     */
    private static function read(): array
    {
        $files = new Filesystem();

        if ($files->exists(self::path())) {
            return (array) json_decode($files->get(self::path()), true);
        }

        return [];
    }

    /**
     * The route the kept values describe.
     *
     * @param  array{world: string, overrides: list<array{screen: string, move: string, waitsForHold: bool}>}  $kept
     * @return InstallerRoute
     */
    private static function routeOf(array $kept): InstallerRoute
    {
        $overrides = array_map(self::overrideOf(...), $kept['overrides']);

        return new InstallerRoute(InstallerWorld::from($kept['world']), $overrides);
    }

    /**
     * The override the kept values describe.
     *
     * @param  array{screen: string, move: string, waitsForHold: bool}  $kept
     * @return RouteOverride
     */
    private static function overrideOf(array $kept): RouteOverride
    {
        return new RouteOverride($kept['screen'], $kept['move'], $kept['waitsForHold']);
    }

    /**
     * The values that describe the route.
     *
     * @param  InstallerRoute  $route
     * @return array{world: string, overrides: list<array{screen: string, move: string, waitsForHold: bool}>}
     */
    private static function valuesOf(InstallerRoute $route): array
    {
        $overrides = [];

        foreach ($route->overrides as $override) {
            $overrides[] = [
                'screen' => $override->screen,
                'move' => $override->move,
                'waitsForHold' => $override->waitsForHold,
            ];
        }

        return [
            'world' => $route->world->value,
            'overrides' => $overrides,
        ];
    }

    /**
     * The file of the map, named after what the installer, its screens and its stand-ins hold now.
     */
    private static function path(): string
    {
        return self::$path ??= sys_get_temp_dir().'/installer-walk-routes.json';
    }
}
