<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A page got the text of an earlier revision again.
 */
final readonly class BookPageRestored implements BookPageEvent
{
    public function __construct(public string $bookId, public string $pageId) {}
}
