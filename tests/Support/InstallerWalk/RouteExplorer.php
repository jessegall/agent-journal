<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * Walks routes once for the whole run and finds the way to a screen: the shortest route already walked that shows it,
 * else the one an earlier run of the same installer kept in the route map, else the worlds' own walks and then each
 * move of each screen they showed, from the known route to that screen, a screen's own actions first.
 */
final class RouteExplorer
{
    /**
     * How many routes the search for one screen walks at most before it gives up.
     */
    private const int MOST_WALKS = 120;

    /**
     * @var array<string, WalkOutcome>
     */
    private static array $outcomes = [];

    /**
     * What walking the route came to, walked the first time it is asked for.
     */
    public static function outcomeOf(InstallerRoute $route): WalkOutcome
    {
        if (! isset(self::$outcomes[$route->name()])) {
            self::$outcomes[$route->name()] = new InstallerWalker($route)->walk();

            self::keepRoutesOf(self::$outcomes[$route->name()]);
        }

        return self::$outcomes[$route->name()];
    }

    /**
     * A route that shows the screen after its own moves, so a move there can follow; none when no world reaches it.
     */
    public static function routeTo(string $screen): InstallerRoute|null
    {
        $known = self::knownRouteTo($screen) ?? RouteMap::routeTo($screen);

        if ($known !== null) {
            return $known;
        }

        $unvisited = array_map(self::plainRoute(...), InstallerWorld::cases());
        $seen = array_flip(array_map(self::nameOf(...), $unvisited));
        $walks = 0;

        while ($unvisited !== [] && $walks < self::MOST_WALKS) {
            $known = self::knownRouteTo($screen);

            if ($known !== null) {
                return $known;
            }

            $route = array_shift($unvisited);
            $isNew = ! isset(self::$outcomes[$route->name()]);
            $outcome = self::outcomeOf($route);
            $walks += $isNew ? 1 : 0;

            foreach (self::branchesOf($outcome) as $branch) {
                if (isset($seen[$branch->name()])) {
                    continue;
                }

                $seen[$branch->name()] = true;

                $unvisited[] = $branch;
            }

            $unvisited = self::byScreenActionFirst($unvisited);
        }

        return self::knownRouteTo($screen);
    }

    /**
     * Keeps the walk's route in the route map for each screen it showed after its own moves.
     */
    private static function keepRoutesOf(WalkOutcome $outcome): void
    {
        foreach ($outcome->screensAfterRoute() as $screen) {
            if (self::leadsTo($outcome, $screen)) {
                RouteMap::keep($screen, $outcome->route);
            }
        }
    }

    /**
     * The routes with the worlds' own walks first, then those whose last move is a screen's own action, then the rest,
     * each in the order found.
     *
     * @param  list<InstallerRoute>  $routes
     * @return list<InstallerRoute>
     */
    private static function byScreenActionFirst(array $routes): array
    {
        $ranked = [
            [],
            [],
            [],
        ];

        foreach ($routes as $route) {
            $ranked[self::rankOf($route)][] = $route;
        }

        return [
            ...$ranked[0],
            ...$ranked[1],
            ...$ranked[2],
        ];
    }

    /**
     * 0 for a world's own walk, 1 for a route ending in a screen's own action, 2 for any other.
     */
    private static function rankOf(InstallerRoute $route): int
    {
        $last = $route->overrides[array_key_last($route->overrides) ?? -1] ?? null;

        if ($last === null) {
            return 0;
        }

        $move = InstallerScreenRegistry::of($last->screen)->move($last->move);

        if ($move->isScreenAction()) {
            return 1;
        }

        return 2;
    }

    /**
     * The name of a route.
     */
    private static function nameOf(InstallerRoute $route): string
    {
        return $route->name();
    }

    /**
     * The route of a world with no moves of its own.
     */
    private static function plainRoute(InstallerWorld $world): InstallerRoute
    {
        return new InstallerRoute($world);
    }

    /**
     * The walked route with the fewest moves of its own that showed the screen after them.
     */
    private static function knownRouteTo(string $screen): InstallerRoute|null
    {
        $found = null;

        foreach (self::$outcomes as $outcome) {
            $isShorter = $found === null || count($outcome->route->overrides) < count($found->overrides);

            if ($isShorter && self::leadsTo($outcome, $screen)) {
                $found = $outcome->route;
            }
        }

        return $found;
    }

    /**
     * Whether the walk, holding no call, went its whole route and showed the screen after it.
     */
    private static function leadsTo(WalkOutcome $outcome, string $screen): bool
    {
        return $outcome->route->heldCall === null && $outcome->hasTakenRoute() && $outcome->hasShownAfterRoute($screen);
    }

    /**
     * The route of the walk with each other move on each screen it showed after its own moves, for the screens this
     * walk is the known route to, so each move of each screen is walked once.
     *
     * @param  WalkOutcome  $outcome
     * @return list<InstallerRoute>
     */
    private static function branchesOf(WalkOutcome $outcome): array
    {
        $branches = [];

        if ($outcome->problem !== null || $outcome->route->heldCall !== null) {
            return [];
        }

        foreach ($outcome->screensAfterRoute() as $key) {
            $screen = InstallerScreenRegistry::of($key);

            if (self::knownRouteTo($key)?->name() !== $outcome->route->name()) {
                continue;
            }

            foreach ($screen->moves as $move) {
                $branches[] = $outcome->route->then($screen, $move);
            }
        }

        return $branches;
    }
}
