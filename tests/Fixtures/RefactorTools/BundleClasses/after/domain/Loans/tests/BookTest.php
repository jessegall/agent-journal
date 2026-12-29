<?php

declare(strict_types=1);

namespace Library\Loans\Tests;

use Library\Loans\Books\Book;

final class BookTest
{
    public function test_a_book_is_made(): Book
    {
        return new Book();
    }
}
