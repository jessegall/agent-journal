<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Http\Pages\BookPageShowPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(BookPageShowPage::class)]
final class BookPageShowPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_page_shows_its_text_between_the_one_before_and_the_one_after_it(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots', "It fits, or not.\n\n## Minutes on a day\n\nMany.");
        $next = $this->page($book, 'Workbench', 'Board');

        $this->get($page->address())->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('article.chapter', 'Bookings')
            ->where('article.title', 'Slots')
            ->where('article.summary', self::TEXT)
            ->where('article.outline.0.text', 'Minutes on a day')
            ->where('article.previous', null)
            ->where('article.next.href', $next->address()));
    }

    public function test_a_page_of_another_book_is_not_found(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Changes');

        $this->withExceptionHandling();

        $this->get(route('books.pages.show', [$this->book()->id, $page->id]))->assertNotFound();
    }
}
