<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A chapter went to another place in its book.
 */
final readonly class BookChapterMoved implements BookEvent
{
    public function __construct(public string $bookId, public string $chapterId) {}
}
