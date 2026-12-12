<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedParameters;

use Countable;

final readonly class ShelfCounter implements Countable
{
    public function __construct(private int $shelves) {}

    public function count(): int
    {
        return $this->shelves;
    }

    public function labelOf(string $shelf, int $width): string
    {
        return $shelf;
    }
}
