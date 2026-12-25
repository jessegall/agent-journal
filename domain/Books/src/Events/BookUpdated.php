<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A book got another title, line or type.
 */
final readonly class BookUpdated implements BookEvent
{
    public function __construct(public string $bookId, public int $number) {}
}
