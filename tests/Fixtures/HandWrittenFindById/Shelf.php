<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandWrittenFindById;

use PhpOption\Option;

/**
 * A shelf that finds books by id by hand, and reads that are no such lookup.
 */
final class Shelf
{
    public function bookWithId(string $id): Option
    {
        return Book::query()->whereKey($id)->option();
    }

    public function bookOfLoan(Loan $loan): Option
    {
        return Book::query()->whereKey($loan->bookId)->option();
    }

    public static function findById(string $id): Option
    {
        return static::query()->whereKey($id)->option();
    }

    public function firstOfBooks(Loan $loan): Option
    {
        return Book::query()->whereKey($loan->bookIds)->option();
    }

    public function firstOfList(): Option
    {
        return Book::query()->whereKey(['a', 'b'])->option();
    }
}
