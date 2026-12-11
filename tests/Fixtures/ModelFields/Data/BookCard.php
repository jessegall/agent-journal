<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelFields\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Tests\Fixtures\ModelFields\Models\Book;

/**
 * A card that copies the book's fields past its Resource is listed, as is one made from the book whole; one that
 * reads them through the Resource passes, and so does a field the Resource does not hold.
 */
#[TypeScript]
final class BookCard extends Data
{
    public function __construct(public readonly string $title, public readonly string $bookcase) {}

    public static function fromBook(Book $book): self
    {
        return self::from(['title' => $book->title, 'bookcase' => $book->bookcase_label]);
    }

    public static function wholeBook(Book $book): self
    {
        return self::from($book);
    }

    public static function throughItsResource(Book $book): self
    {
        return self::from(['title' => $book->asResource()->title, 'bookcase' => $book->bookcase_label]);
    }

    public static function throughThreeLocals(Book $book): self
    {
        $title = $book->title;
        $short = trim($title);
        $fields = ['title' => $short, 'bookcase' => $book->bookcase_label];

        return self::from($fields);
    }

    public static function json(Book $book): \Illuminate\Http\JsonResponse
    {
        return new \Illuminate\Http\JsonResponse(['title' => $book->title]);
    }
}
