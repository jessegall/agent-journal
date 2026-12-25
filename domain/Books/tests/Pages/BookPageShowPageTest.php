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
        $page = $this->page($book, 'A booking', 'When a slot is free', "It fits, or not.\n\n## Minutes on a day\n\nMany.");
        $next = $this->page($book, 'The workbench', 'The board');

        $this->get($page->address())->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('article.chapter', 'A booking')
            ->where('article.title', 'When a slot is free')
            ->where('article.summary', 'It fits, or not.')
            ->where('article.outline.0.text', 'Minutes on a day')
            ->where('article.previous', null)
            ->where('article.next.href', $next->address()));
    }

    public function test_a_page_of_another_book_is_not_found(): void
    {
        $this->actor();
        $page = $this->page($this->book(), 'A booking', 'Changes');
        $this->withExceptionHandling();

        $this->get(route('books.pages.show', [$this->book()->id, $page->id]))->assertNotFound();
    }
}
