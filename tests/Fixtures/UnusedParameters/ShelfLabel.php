<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedParameters;

/**
 * A family whose abstract method takes a parameter that no implementation reads, and one that some read.
 */
abstract class ShelfLabel
{
    abstract public function labelOf(string $shelf, int $width, bool $isWide): string;
}
