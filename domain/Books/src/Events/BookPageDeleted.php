<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A page was deleted.
 */
final readonly class BookPageDeleted implements BookPageEvent
{
    public function __construct(public string $bookId, public string $pageId) {}
}
