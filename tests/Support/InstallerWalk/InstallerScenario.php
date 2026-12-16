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
        $route = $this->route ?? $this->routeToMove();

        return $route === null ? null : RouteExplorer::outcomeOf($route);
    }

    /**
     * The route that shows the scenario's screen and then takes its move there.
     */
    private function routeToMove(): InstallerRoute|null
    {
        $screen = InstallerScreenRegistry::of((string) $this->screen);
        $route = RouteExplorer::routeTo($screen->key);

        return $route?->then($screen, $screen->move((string) $this->move));
    }
}
