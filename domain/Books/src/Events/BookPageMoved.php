<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A page went to another place in its book.
 */
final readonly class BookPageMoved implements BookPageEvent
{
    public function __construct(public string $bookId, public string $pageId) {}
}
