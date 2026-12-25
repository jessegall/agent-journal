<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A page that was deleted stands in its book again.
 */
final readonly class BookPagePutBack implements BookPageEvent
{
    public function __construct(public string $bookId, public string $pageId) {}
}
