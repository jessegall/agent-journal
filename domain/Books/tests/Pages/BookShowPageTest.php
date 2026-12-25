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
        $book = $this->book(['A booking', 'Open questions']);
        $page = $this->page($book, 'A booking', 'When a slot is free');
        $questions = $this->page($book, 'Open questions', 'Open questions');

        $this->get(route('books.show', $book->id))->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->component('reading/Index')
            ->where('name', 'Workshop planner')
            ->where('article.summary', 'How the shop plans its repairs.')
            ->where('contents.chapters.0.pages.0.href', $page->address())
            ->where('contents.chapters.1.href', $questions->address())
            ->where('contents.chapters.1.pages', []));
    }
}
