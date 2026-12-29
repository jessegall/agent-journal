<?php

declare(strict_types=1);

namespace Extension\Library\Shelves\Tests;

use Extension\Library\Shelves\Books\Book;

final class BookTest
{
    public function test_a_book_is_made(): Book
    {
        return new Book();
    }
}
