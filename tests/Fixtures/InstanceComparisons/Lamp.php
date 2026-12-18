<?php

declare(strict_types=1);

namespace Tests\Fixtures\InstanceComparisons;

/**
 * A lamp with a colour.
 */
final class Lamp
{
    public function __construct(public readonly string $colour) {}

    /**
     * The colour the lamp is known by.
     */
    public function key(): string
    {
        return $this->colour;
    }

    /**
     * Whether the other lamp is brighter or of the same colour.
     */
    public function isLike(Lamp $other): bool
    {
        return $this->colour === $other->colour;
    }
}
