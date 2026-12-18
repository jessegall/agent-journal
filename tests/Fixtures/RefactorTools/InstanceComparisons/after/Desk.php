<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InstanceComparisons;

/**
 * A desk with one lamp.
 */
final class Desk
{
    public function __construct(private readonly Lamp $lamp, public readonly string $colour) {}

    /**
     * Whether the lamp is the one on the desk.
     */
    public function holds(Lamp $lamp): bool
    {
        return $this->lamp->equals($lamp);
    }

    /**
     * Whether the lamp is another one than the one on the desk.
     */
    public function lacks(Lamp $lamp): bool
    {
        return $lamp->doesNotEqual($this->lamp);
    }

    /**
     * Whether the desk has the colour of its lamp.
     */
    public function matches(): bool
    {
        return $this->colour === $this->lamp->colour;
    }
}
