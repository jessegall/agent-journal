<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Http;

use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\BookCardData;
use Domain\Books\Data\UpdateBookPageData;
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

    public function test_a_card_of_a_book_never_opened_takes_only_the_pages_it_shows(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);

        foreach (range(1, 10) as $number) {
            $this->page($book, 'Bookings', "Page {$number}");
        }

        $pages = $this->app->make(BookNewsReader::class)->livePagesOf($book, BookCardData::SHOWN_PAGES);

        $this->assertCount(BookCardData::SHOWN_PAGES, $pages);
    }

    public function test_a_card_for_a_book_the_viewer_read_loads_only_changed_pages(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);
        $read = $this->page($book, 'Bookings', 'Read page');

        foreach (range(1, 5) as $number) {
            $this->page($book, 'Bookings', "Page {$number}");
        }

        $this->dispatch(new MarkBookPageReadCommand($read->id));
        $this->travel(1)->seconds();
        $writer = $this->newActor();
        $this->asActor(
            $writer,
            fn () => $this->dispatch(new UpdateBookPageCommand($read->id, UpdateBookPageData::new(body: 'Updated text.'))),
        );

        $card = $this->cardOf($book);

        $this->assertSame(['Read page'], array_column($card->pages, 'title'));
    }

    /**
     * The card of the book, with the pages its viewer sees as live.
     */
    private function cardOf(Book $book): BookCardData
    {
        $livePages = $this->app->make(BookNewsReader::class)->livePagesOf($book, BookCardData::SHOWN_PAGES);

        return BookCardData::ofBook(Book::query()->withPageFacts()->findOrFail($book->id), $livePages);
    }
}
