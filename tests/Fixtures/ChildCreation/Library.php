<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildCreation;

final class Library
{
    public function shelve(Shelf $shelf, string $title): Book
    {
        return Book::create($shelf, $title);
    }

    public function newShelf(): Shelf
    {
        return Shelf::create();
    }
}
