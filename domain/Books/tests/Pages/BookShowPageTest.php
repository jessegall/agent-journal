<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Http\Pages\BookShowPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(BookShowPage::class)]
final class BookShowPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_cover_names_every_page_by_chapter_with_its_first_sentence(): void
    {
        $this->actor();

        $book = $this->book(['Bookings', 'Questions']);
        $page = $this->page($book, 'Bookings', 'Slots', 'It fits, or not. That depends.');

        $this->get(route('books.show', $book->id))->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->component('reading/Index')
            ->where('name', 'Planner')
            ->where('contents', null)
            ->where('back.href', route('books.index'))
            ->where('mainComponent.path', 'pages/books/Cover')
            ->where('typeLabel', null)
            ->where('facts.summary', self::SUMMARY)
            ->where('facts.pageCount', 1)
            ->where('chapters.0.title', 'Bookings')
            ->where('chapters.0.pages.0.href', $page->address())
            ->where('chapters.0.pages.0.line', 'It fits, or not.')
            ->where('chapters.1.pages', [])
            ->etc());
    }

    public function test_a_book_that_is_gone_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('books.show', '01kzzzzzzzzzzzzzzzzzzzzzzz'))->assertNotFound();
    }
}
