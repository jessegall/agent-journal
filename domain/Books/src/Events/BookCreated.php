<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A book was created.
 */
final readonly class BookCreated implements BookEvent
{
    public function __construct(public string $bookId, public int $number) {}
}
