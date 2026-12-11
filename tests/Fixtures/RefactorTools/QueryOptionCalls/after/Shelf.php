<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\QueryOptionCalls;

use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * A shelf whose reads wrap first() in an Option by hand, and reads that do not.
 */
final class Shelf
{
    public function bookWithId(string $id): Option
    {
        return Book::query()->withId($id)->option();
    }

    public function anyBook(): Option
    {
        return Book::query()->newestFirst()->option();
    }

    public function label(): Option
    {
        return $this->labelOfShelf()->option();
    }

    public function labelOfShelf(): HasOne
    {
        return $this->hasOne(Label::class);
    }

    public function firstOfList(array $books): Option
    {
        $book = collect($books)->first();

        return Option::fromValue($book);
    }

    public function bookNoted(): Option
    {
        $book = Book::query()->first();
        $this->note($book);

        return Option::fromValue($book);
    }

    public function bookTitle(): Option
    {
        $book = Book::query()->option();

        return $book->map(static fn (Book $kept): string => $kept->title);
    }

    private function note(Book|null $book): void {}
}
