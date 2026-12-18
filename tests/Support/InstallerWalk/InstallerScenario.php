<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * One way through the installer a test walks: a world's own walk, Esc while a step runs, or one move on one screen,
 * reached by whatever route shows that screen.
 */
final readonly class InstallerScenario
{
    public function __construct(
        public string $name,
        public InstallerRoute|null $route = null,
        public string|null $screen = null,
        public string|null $move = null,
    ) {}

    /**
     * What walking the scenario came to; none when no world shows its screen.
     */
    public function walk(): WalkOutcome|null
    {
        $outcome = $this->outcomeOnce();

        if ($outcome === null || $this->route !== null || $outcome->hasTakenRoute()) {
            return $outcome;
        }

        RouteMap::forget((string) $this->screen);

        return $this->outcomeOnce();
    }

    /**
     * What walking the scenario's route came to; a kept route that no longer leads to its screen is not taken whole,
     * and is searched for again after it is forgotten.
     */
    private function outcomeOnce(): WalkOutcome|null
    {
        $route = $this->route ?? $this->routeToMove();

        if ($route === null) {
            return null;
        }

        return RouteExplorer::outcomeOf($route);
    }

    /**
     * The route that shows the scenario's screen, takes its move there and stops once the next screen shows.
     */
    private function routeToMove(): InstallerRoute|null
    {
        $screen = InstallerScreenRegistry::of((string) $this->screen);

        return RouteExplorer::routeTo($screen->key)?->thenStopping($screen, $screen->move((string) $this->move));
    }
}
