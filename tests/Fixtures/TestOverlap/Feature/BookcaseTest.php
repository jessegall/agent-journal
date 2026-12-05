<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestOverlap\Feature;

/**
 * Tests of the overlap fixture: two that rest on the same facts, and one that a command test covers.
 */
final class BookcaseTest
{
    public function test_a_stacked_book_is_on_the_bookcase(): void
    {
        $this->bus->run(new StackBookCommand('book-1'));
        $bookcase = Bookcase::query()->sole();

        $this->assertCount(1, $bookcase->books);
        $this->assertSame('book-1', $bookcase->books[0]->id);
    }

    public function test_a_stacked_book_is_the_only_one(): void
    {
        $this->bus->run(new StackBookCommand('book-2'));
        $bookcase = Bookcase::query()->sole();

        $this->assertCount(1, $bookcase->books);
        $this->assertSame('book-2', $bookcase->books[0]->id);
    }

    public function test_a_lent_book_leaves_the_bookcase(): void
    {
        $this->bus->run(new LendBookCommand('book-3'));
        $bookcase = Bookcase::query()->sole();

        $this->assertCount(0, $bookcase->books);
        $this->assertTrue($bookcase->isEmpty());
    }
}
