<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A page got another title, text or status.
 */
final readonly class BookPageUpdated implements BookPageEvent
{
    public function __construct(public string $bookId, public string $pageId) {}
}
