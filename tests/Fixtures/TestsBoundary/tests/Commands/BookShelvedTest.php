<?php

declare(strict_types=1);

namespace Tests\Commands;

use Domain\Bookcase\Models\Book;
use Tests\TestCase;

/**
 * A core test that names a domain's model: the test belongs in the domain's own tests folder.
 */
final class BookShelvedTest extends TestCase
{
    public function test_a_book_is_shelved(): void
    {
        $this->assertSame('book', Book::TYPE);
    }
}
