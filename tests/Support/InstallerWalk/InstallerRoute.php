<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * A way through the installer: the world it runs in, the moves it takes in place of the usual ones, in order, and the
 * Docker call it holds so a move can be taken while that step runs.
 */
final readonly class InstallerRoute
{
    /**
     * @param  InstallerWorld  $world
     * @param  list<RouteOverride>  $overrides
     * @param  string|null  $heldCall
     */
    public function __construct(
        public InstallerWorld $world,
        public array $overrides = [],
        public string|null $heldCall = null,
    ) {}

    /**
     * The route that presses Esc on the progress screen while the step making the Docker call runs.
     */
    public static function quittingDuring(string $heldCall): self
    {
        $override = new RouteOverride('install-progress', 'key:escape', waitsForHold: true);

        return new self(InstallerWorld::DockerReady, [$override], $heldCall);
    }

    /**
     * This route, then the move at the next showing of the screen; the same route when the move is the one a person
     * takes there anyway.
     */
    public function then(InstallerScreen $screen, ScreenMove $move): self
    {
        if ($screen->defaultMove()?->key === $move->key) {
            return $this;
        }

        $overrides = [
            ...$this->overrides,
            new RouteOverride($screen->key, $move->key),
        ];

        return new self($this->world, $overrides, $this->heldCall);
    }

    /**
     * The route as one line, which tells two routes apart.
     */
    public function name(): string
    {
        $segments = [
            $this->world->value,
            ...array_map(self::nameOf(...), $this->overrides),
        ];

        if ($this->heldCall !== null) {
            $segments[] = "holding docker {$this->heldCall}";
        }

        return implode(' > ', $segments);
    }

    /**
     * The name of one override.
     */
    private static function nameOf(RouteOverride $override): string
    {
        return $override->name();
    }
}
