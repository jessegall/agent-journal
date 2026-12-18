<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InstanceComparisons;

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
}
