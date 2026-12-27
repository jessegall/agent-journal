<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Http;

use App\Http\Support\RecordNumberWriter;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Http\BookPageNameSource;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPageNameSource::class)]
final class BookPageNameSourceTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_page_named_by_its_id_shows_as_its_title_linked_to_it(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->assertSame("Read [Slots]({$page->address()}).", $this->shown("Read book_page:{$page->id}."));
    }

    public function test_a_title_with_signs_of_markdown_stays_the_words_of_its_link(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots [new] *now*');

        $this->assertSame("[Slots \\[new\\] \\*now\\*]({$page->address()})", $this->shown("book_page:{$page->id}"));
    }

    public function test_a_deleted_page_stays_as_it_was_written(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->dispatch(new DeleteBookPageCommand($page->id));

        $this->assertSame("book_page:{$page->id}", $this->shown("book_page:{$page->id}"));
    }

    /**
     * The text as its reader sees it.
     */
    private function shown(string $text): string
    {
        return $this->app->make(RecordNumberWriter::class)->textOf($text);
    }
}
