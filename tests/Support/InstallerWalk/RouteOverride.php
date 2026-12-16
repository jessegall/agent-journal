<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * A move a route takes in place of the usual one, the first time its screen shows after the overrides before it;
 * when it waits for a held call, it is taken only once Docker holds that call.
 */
final readonly class RouteOverride
{
    public function __construct(
        public string $screen,
        public string $move,
        public bool $waitsForHold = false,
    ) {}

    /**
     * The override as it stands in a route's name: the screen and the move.
     */
    public function name(): string
    {
        $held = $this->waitsForHold ? ' while held' : '';

        return "{$this->screen} {$this->move}{$held}";
    }
}
