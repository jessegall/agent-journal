<?php

declare(strict_types=1);

namespace Tests\Fixtures\SequenceNumbers;

/**
 * No model: the next place it works out for itself is left.
 */
final class ShelfCounter
{
    public int $next = 0;

    public function count(Bookcase $bookcase): void
    {
        $this->next = (int) $bookcase->shelves()->max('place') + 1;
    }
}
