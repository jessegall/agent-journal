<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A chapter that was deleted stands in its book again.
 */
final readonly class BookChapterPutBack implements BookEvent
{
    public function __construct(public string $bookId, public string $chapterId) {}
}
