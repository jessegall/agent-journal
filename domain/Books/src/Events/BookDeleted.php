<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A book was deleted, with every page of it.
 */
final readonly class BookDeleted implements BookEvent
{
    public function __construct(public string $bookId, public int $number) {}
}
