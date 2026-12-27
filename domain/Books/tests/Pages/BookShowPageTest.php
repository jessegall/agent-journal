<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Http\Pages\BookShowPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookShowPage::class)]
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
            ->where('outline', [])
            ->etc());
    }

    public function test_a_long_book_has_its_chapters_beside_the_cover(): void
    {
        $this->actor();

        $book = $this->book(['Bookings', 'Workbench']);

        foreach (range(1, 30) as $number) {
            $this->page($book, 'Bookings', "Page {$number}");
        }

        $this->get($book->address())->assertInertia(fn (AssertableInertia $shown) => $shown
            ->has('outline', 2)
            ->where('outline.1.text', 'Workbench')
            ->where('outline.1.anchor', $this->chapterId($book, 'Workbench'))
            ->etc());
    }

    public function test_a_book_that_is_gone_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('books.show', '01kzzzzzzzzzzzzzzzzzzzzzzz'))->assertNotFound();
    }
}
