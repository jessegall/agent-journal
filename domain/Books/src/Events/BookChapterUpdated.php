<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A chapter of a book got another title.
 */
final readonly class BookChapterUpdated implements BookEvent
{
    public function __construct(public string $bookId, public string $chapterId) {}
}
