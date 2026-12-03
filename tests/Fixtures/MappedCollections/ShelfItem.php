<?php

declare(strict_types=1);

namespace Tests\Fixtures\MappedCollections;

use Spatie\LaravelData\Data;

/**
 * One item on a shelf, made from a stored book.
 */
final class ShelfItem extends Data
{
    public function __construct(public readonly string $title) {}

    public static function fromBook(Book $book): self
    {
        return self::from(['title' => strtoupper($book->title)]);
    }
}
