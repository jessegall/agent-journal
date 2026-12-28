<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Http;

use Domain\Books\Data\BookCardData;
use Domain\Books\Http\Support\BookNewsReader;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookCardData::class)]
final class BookCardDataTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_pages_on_the_card_stand_in_the_order_the_book_reads_them(): void
    {
        $this->actor();

        $book = $this->book(['Bookings', 'Workbench']);
        $this->page($book, 'Bookings', 'Slots');
        $this->page($book, 'Bookings', 'Changes');
        $this->page($book, 'Workbench', 'Board');

        $card = $this->cardOf(Book::query()->findOrFail($book->id));

        $this->assertSame(['Slots', 'Changes', 'Board'], array_column($card->pages, 'title'));
    }

    /**
     * The card of the book, with the pages its viewer sees as live.
     */
    private function cardOf(Book $book): BookCardData
    {
        $livePages = $this->app->make(BookNewsReader::class)->livePagesOf($book);

        return BookCardData::ofBook(Book::query()->withPageFacts()->findOrFail($book->id), $livePages);
    }
}
