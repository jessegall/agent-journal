<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameClosures;

/**
 * A class with no closure on the flagged line.
 */
final class Plain
{
    public function total(int $first, int $second): int
    {
        return $first + $second;
    }
}
