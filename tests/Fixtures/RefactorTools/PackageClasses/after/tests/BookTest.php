<?php

declare(strict_types=1);

namespace Domain\Library\Tests;

use Domain\Library\Books\Book;

final class BookTest
{
    public function test_a_book(): void
    {
        new Book();
    }
}
