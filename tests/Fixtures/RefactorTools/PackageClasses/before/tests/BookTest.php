<?php

declare(strict_types=1);

namespace Domain\Shelves\Tests;

use Domain\Shelves\Books\Book;

final class BookTest
{
    public function test_a_book(): void
    {
        new Book();
    }
}
