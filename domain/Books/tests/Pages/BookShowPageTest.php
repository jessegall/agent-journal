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

    public function test_the_front_shows_the_line_and_the_contents_beside_it(): void
    {
        $this->actor();

        $book = $this->book(['Bookings', 'Questions']);
        $page = $this->page($book, 'Bookings', 'Slots');
        $questions = $this->page($book, 'Questions', 'Questions');

        $this->get(route('books.show', $book->id))->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->component('reading/Index')
            ->where('name', 'Planner')
            ->where('article.summary', self::SUMMARY)
            ->where('contents.chapters.0.pages.0.href', $page->address())
            ->where('contents.chapters.1.href', $questions->address())
            ->where('contents.chapters.1.pages', []));
    }
}
