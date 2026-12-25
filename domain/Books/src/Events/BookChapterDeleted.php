<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A chapter was deleted, with every page in it.
 */
final readonly class BookChapterDeleted implements BookEvent
{
    public function __construct(public string $bookId, public string $chapterId) {}
}
