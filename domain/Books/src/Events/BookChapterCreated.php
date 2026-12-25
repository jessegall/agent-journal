<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A chapter was added to a book.
 */
final readonly class BookChapterCreated implements BookEvent
{
    public function __construct(public string $bookId, public string $chapterId) {}
}
