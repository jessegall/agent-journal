<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Http;

use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\BookPageNewsData;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Http\Support\BookNewsReader;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookNewsReader::class)]
final class BookNewsReaderTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_nothing_is_new_to_somebody_who_never_opened_the_book(): void
    {
        $this->actor();

        $book = $this->book();

        $this->page($book, 'Bookings', 'Slots');

        $this->assertSame([], $this->newsIn($book));
    }

    public function test_only_the_blocks_that_were_added_since_are_new(): void
    {
        $this->actor();

        $book = $this->book();
        $read = $this->page($book, 'Bookings', 'Slots', "It fits.\n\nOne.\n\nTwo.");
        $same = $this->page($book, 'Bookings', 'Changes');

        $this->dispatch(new MarkBookPageReadCommand($read->id));
        $this->dispatch(new MarkBookPageReadCommand($same->id));

        $body = "It fits.\n\nOne.\n\n## Later\n\nThree.\n\nTwo.\n\nFour.";

        $this->asActor(
            $this->newActor(),
            fn () => $this->dispatch(new UpdateBookPageCommand($read->id, UpdateBookPageData::new(body: $body))),
        );

        $news = $this->newsIn($book);

        $this->assertSame([$read->id], array_keys($news));
        $this->assertSame([1, 2, 4], $news[$read->id]->blocks);
        $this->assertSame(2, $news[$read->id]->sectionCount);
    }

    public function test_what_a_reader_wrote_themselves_is_not_new_to_them(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots');

        $this->dispatch(new MarkBookPageReadCommand($page->id));
        $this->dispatch(new UpdateBookPageCommand($page->id, UpdateBookPageData::new(body: "It fits.\n\nThree.")));

        $this->assertSame([], $this->newsIn($book));
    }

    public function test_a_page_that_came_after_the_first_look_at_the_book_is_new(): void
    {
        $this->actor();

        $book = $this->book();
        $first = $this->page($book, 'Bookings', 'Slots');
        $unread = $this->page($book, 'Bookings', 'Changes');

        $this->travel(1)->minutes();
        $this->dispatch(new MarkBookPageReadCommand($first->id));
        $this->travel(1)->minutes();

        $later = $this->page($book, 'Workbench', 'Board');
        $news = $this->newsIn($book);

        $this->assertArrayNotHasKey($unread->id, $news);
        $this->assertSame(__('books.news.new'), $news[$later->id]->label);
    }

    /**
     * What is new in the book to the actor, by the id of the page.
     *
     * @return array<string, BookPageNewsData>
     */
    private function newsIn(Book $book): array
    {
        return $this->app->make(BookNewsReader::class)->newsIn($book);
    }
}
