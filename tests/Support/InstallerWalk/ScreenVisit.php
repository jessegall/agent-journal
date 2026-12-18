<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

/**
 * One showing of a screen during a walk, with the move the user took on it, none while the screen worked on its own,
 * and whether the route named that move.
 */
final readonly class ScreenVisit
{
    public function __construct(
        public string $screen,
        public ScreenMove|null $move = null,
        public bool $isRouteMove = false,
    ) {}

    /**
     * The visit with the move taken on it, named by the route or not.
     */
    public function withMove(ScreenMove $move, bool $isRouteMove): self
    {
        return new self($this->screen, $move, $isRouteMove);
    }

    /**
     * The visit as it stands in a report: the screen, and the move in brackets.
     */
    public function name(): string
    {
        if ($this->move === null) {
            return $this->screen;
        }

        return "{$this->screen} [{$this->move->label}]";
    }
}
