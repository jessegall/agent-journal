<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Http\Pages\BooksIndexPage;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(BooksIndexPage::class)]
final class BooksIndexPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_book_says_how_far_it_is_and_who_writes_in_it(): void
    {
        $actor = $this->actor();
        $book = $this->book();

        $this->page($book, 'Bookings', 'Slots');

        $this->beingWritten($book);

        $this->get('/books')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('books/Index')
            ->where('results.total', 1)
            ->where('results.groups', [])
            ->where('results.items.0.href', $book->address())
            ->where('results.items.0.facts.pageCount', 2)
            ->where('results.items.0.facts.writtenCount', 1)
            ->where('results.items.0.facts.writer.name', $actor->name())
            ->where('results.items.0.facts.writer.isWriting', true)
            ->etc());
    }

    public function test_the_book_with_the_newest_change_comes_first_also_when_only_a_page_changed(): void
    {
        $this->actor();

        $first = $this->book();
        $page = $this->page($first, 'Bookings', 'Slots');

        $this->travel(1)->minutes();

        $second = $this->book();

        $this->assertSame([$second->id, $first->id], $this->listedIds('/books'));

        $this->travel(1)->minutes();
        $this->dispatch(new UpdateBookPageCommand($page->id, UpdateBookPageData::new('Free slots')));

        $this->assertSame([$first->id, $second->id], $this->listedIds('/books'));
    }

    public function test_a_book_of_one_page_opens_at_that_page(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->get('/books')->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('results.items.0.href', $page->address())
            ->etc());
    }

    public function test_a_search_and_a_project_keep_the_books_that_fit(): void
    {
        $this->actor();

        $this->book();

        $projectId = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')))->id;
        $orders = $this->dispatch(new CreateBookCommand(CreateBookData::new('Orders', project: $projectId)));

        $this->assertSame([$orders->id], $this->listedIds('/books?search=orders'));
        $this->assertSame([$orders->id], $this->listedIds("/books?project={$projectId}"));
    }

    public function test_a_journal_without_books_offers_the_types_and_the_help(): void
    {
        $this->actor();

        $this->get('/books')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true)
            ->has('types', 4)
            ->where('types.0.href', route('books.new', 'functional_design'))
            ->where('helpBook.href', route('help'))
            ->where('helpBook.pageCount', static fn (int $count): bool => $count > 0)
            ->etc());
    }

    /**
     * Adds a page to the book that somebody is writing.
     */
    private function beingWritten(Book $book): void
    {
        $page = $this->page($book, 'Workbench', 'Board');
        $data = UpdateBookPageData::new(status: BookPageStatus::Writing);

        $this->dispatch(new UpdateBookPageCommand($page->id, $data));
    }

    /**
     * The ids of the books at the address, in their order.
     *
     * @return list<string>
     */
    private function listedIds(string $address): array
    {
        return array_column($this->get($address)->inertiaProps('results.items'), 'key');
    }
}
