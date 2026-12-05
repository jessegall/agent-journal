<?php

declare(strict_types=1);

namespace Tests\Fixtures\MappedCollections;

/**
 * A stored book a bookcase item is made from.
 */
final readonly class Book
{
    public function __construct(public string $title) {}
}
