<?php

declare(strict_types=1);

namespace Tests\Fixtures\MappedCollections;

/**
 * A bookcase's label text, made from a book.
 */
final class Label
{
    public static function fromBook(Book $book): string
    {
        return $book->title;
    }
}
