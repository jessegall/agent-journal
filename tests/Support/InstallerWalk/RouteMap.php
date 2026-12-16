<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use Illuminate\Filesystem\Filesystem;

/**
 * The route found to each screen, kept in a temporary file named after what the installer and its stand-ins hold, so a
 * later run of the same installer starts each screen's moves without searching for the screen again.
 */
final class RouteMap
{
    /**
     * The folders and files of the project whose contents decide which route leads where.
     */
    private const array SOURCES = [
        'install.sh',
        'installer',
        'resources/terminal',
        'scripts/lib',
        'tests/Fixtures/InstallerWalk',
        'app/Engine/Testing/Docker',
    ];

    private static string|null $path = null;

    /**
     * The route kept for the screen; none when no run of this installer found one yet.
     */
    public static function routeTo(string $screen): InstallerRoute|null
    {
        $kept = self::read()[$screen] ?? null;

        return $kept === null ? null : self::routeOf($kept);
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
     * Every kept route by its screen.
     *
     * @return array<string, array{world: string, overrides: list<array{screen: string, move: string, waitsForHold: bool}>}>
     */
    private static function read(): array
    {
        $files = new Filesystem();

        return $files->exists(self::path()) ? (array) json_decode($files->get(self::path()), true) : [];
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
        return self::$path ??= sys_get_temp_dir().'/installer-walk-routes-'.self::fingerprint().'.json';
    }

    /**
     * A hash of every file the routes depend on.
     */
    private static function fingerprint(): string
    {
        $files = new Filesystem();
        $root = dirname(__DIR__, 3);
        $hashes = [];

        foreach (self::SOURCES as $source) {
            $paths = $files->isDirectory("{$root}/{$source}") ? $files->allFiles("{$root}/{$source}") : ["{$root}/{$source}"];

            foreach ($paths as $path) {
                $hashes[] = md5_file((string) $path);
            }
        }

        return md5(implode('', $hashes));
    }
}
