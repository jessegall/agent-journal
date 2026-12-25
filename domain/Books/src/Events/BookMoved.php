<?php

declare(strict_types=1);

namespace Domain\Books\Events;

/**
 * A book went to another project, or stays without one.
 */
final readonly class BookMoved implements BookEvent
{
    public function __construct(public string $bookId, public int $number) {}
}
