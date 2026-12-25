<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A page was added to a book.
 */
final readonly class BookPageCreated implements BookPageEvent
{
    public function __construct(public string $bookId, public string $pageId) {}
}
