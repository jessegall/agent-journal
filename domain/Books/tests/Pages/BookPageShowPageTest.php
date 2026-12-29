<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Http\Pages\BookPageShowPage;
use Domain\Books\Http\Support\DeletedEntryReader;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPageShowPage::class)]
final class BookPageShowPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

    #[TestWith(['books'])]
    #[TestWith(['book_chapters'])]
    public function test_a_page_of_a_long_book_asks_as_much_as_one_of_a_short_book(string $table): void
    {
        $this->actor();

        $open = function (int $pageCount) use ($table): int {
            $book = $this->book();

            foreach (range(1, $pageCount) as $number) {
                $page = $this->page($book, 'Bookings', "Page {$number}");
            }

            $address = $page->fresh()->address();

            return count($this->queriesOn($table, fn (): TestResponse => $this->get($address)->assertOk()));
        };

        $open(2);

        $this->assertSame($open(2), $open(9));
    }

    public function test_a_reading_page_reads_the_chapters_of_its_book_once_for_all_its_parts(): void
    {
        $this->actor();

        $book = $this->book();

        $this->page($book, 'Bookings', 'Slots');

        $address = $this->page($book, 'Workbench', 'Board')->address();
        $queries = $this->queriesOn('book_chapters', fn (): TestResponse => $this->get($address)->assertOk());

        $chapterReads = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"book_id" = ?'));

        $this->assertCount(1, $chapterReads);
    }

    public function test_the_only_page_of_a_book_stands_under_its_project(): void
    {
        $this->actor();

        $page = $this->page($this->book(['Bookings']), 'Bookings', 'Slots');

        $this->get($page->address())->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('article.title', 'Slots')
            ->where('article.chapter', null)
            ->etc());
    }

    public function test_a_page_of_another_book_is_not_found(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Changes');

        $this->withExceptionHandling();

        $this->get(route('books.pages.show', [$this->book()->id, $page->id]))->assertNotFound();
    }

    public function test_a_search_finds_a_heading_under_its_page_and_a_page_by_its_words(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots', "It fits, or not.\n\n## Parts first\n\nThey are here.");

        $this->page($book, 'Workbench', 'Board', 'A part is missing.');

        $this->get("{$page->address()}?words=part")->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->missing('hitGroups')
            ->reloadOnly('hitGroups', static fn (AssertableInertia $found) => $found
                ->has('hitGroups', 1)
                ->has('hitGroups.0.hits', 2)
                ->where('hitGroups.0.hits.0.title', 'Parts first')
                ->where('hitGroups.0.hits.0.owner', 'Slots')
                ->where('hitGroups.0.hits.0.href', "{$page->address()}#heading-parts-first")
                ->where('hitGroups.0.hits.1.title', 'Board')
                ->where('hitGroups.0.hits.1.owner', null)));
    }

    public function test_a_page_says_how_far_it_is_and_what_can_be_opened_with_it(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots');

        $this->dispatch(new UpdateBookPageCommand($page->id, UpdateBookPageData::new(status: BookPageStatus::Writing)));

        $this->get($page->address())->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('pageState.status', 'writing')
            ->where('pageState.panel', null)
            ->where('pageState.historyHref', "{$page->address()}/history")
            ->where('contents.chapters.0.pages.0.mark', 'writing')
            ->where('contents.chapters.0.isOpen', true)
            ->where('contents.chapters.1.isOpen', false)
            ->etc());
    }

    public function test_the_contents_come_with_where_each_change_goes_once_somebody_changes_them(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);
        $page = $this->page($book, 'Bookings', 'Slots');
        $shown = $this->get($page->address());

        $shown->assertInertia(static fn (AssertableInertia $opened) => $opened
            ->missing('editedContents')
            ->reloadOnly('editedContents', static fn (AssertableInertia $read) => $read
                ->where('editedContents.chapters.0.title', 'Bookings')
                ->where('editedContents.chapters.0.pages.0.id', $page->id)
                ->where('editedContents.chapters.0.delete.confirm', __('books.contents.delete_question', ['title' => 'Bookings']))
                ->where('editedContents.chapters.0.pages.0.delete.confirm', __('books.contents.delete_question', ['title' => 'Slots']))
                ->has('editedContents.addChapterHref')));
    }

    public function test_the_contents_name_what_was_deleted_and_can_be_put_back(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots');
        $gonePage = $this->page($book, 'Bookings', 'Repairs');
        $goneChapterId = $this->chapterId($book, 'Workbench');

        $this->page($book, 'Workbench', 'Board');
        $this->dispatch(new DeleteBookPageCommand($gonePage->id));
        $this->travel(1)->minutes();

        $other = $this->newActor();

        $this->asActor($other, fn () => $this->dispatch(new DeleteBookChapterCommand($book->id, $goneChapterId)));

        $this->get($page->address())->assertInertia(static fn (AssertableInertia $opened) => $opened
            ->reloadOnly('editedContents', static fn (AssertableInertia $read) => $read
                ->where('editedContents.deletedCount', 2))
            ->reloadOnly('deletedEntries', static fn (AssertableInertia $read) => $read
                ->has('deletedEntries.entries', 2)
                ->where('deletedEntries.entries.0.id', $goneChapterId)
                ->where('deletedEntries.entries.0.name', $other->name())
                ->where('deletedEntries.entries.1.id', $gonePage->id)
                ->where('deletedEntries.entries.1.detail', 'Bookings')));
    }

    #[WritesRecords('more deleted pages than commands make in one test')]
    public function test_more_deleted_entries_than_a_query_gives_back_are_read_a_page_at_a_time(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($book, 'Bookings', 'Slots');
        $oldest = $this->page($book, 'Bookings', 'Repairs');
        $chapterId = $this->chapterId($book, 'Workbench');
        $inside = $this->page($book, 'Workbench', 'Board');
        $this->dispatch(new DeleteBookPageCommand($oldest->id));
        $this->seedDeletedPages($oldest->id, 500);
        $this->travel(10)->minutes();
        $this->dispatch(new DeleteBookChapterCommand($book->id, $chapterId));

        $this->get($page->address())->assertInertia(static fn (AssertableInertia $opened) => $opened
            ->reloadOnly('editedContents', static fn (AssertableInertia $read) => $read
                ->where('editedContents.deletedCount', 502))
            ->reloadOnly('deletedEntries', static fn (AssertableInertia $read) => $read
                ->has('deletedEntries.entries', 50)
                ->where('deletedEntries.entries.0.id', $chapterId)
                ->where('deletedEntries.pager.lastPage', 11)));

        $this->get("{$page->address()}?deleted=11")->assertInertia(static fn (AssertableInertia $opened) => $opened
            ->reloadOnly('deletedEntries', static fn (AssertableInertia $read) => $read
                ->has('deletedEntries.entries', 2)
                ->where('deletedEntries.entries.1.id', $oldest->id)));

        $this->dispatch(new PutBackBookPageCommand($book->id, $oldest->id));

        $this->assertNotContains($inside->id, $this->idsOfDeletedEntries($book));
        $this->assertCount(501, array_unique($this->idsOfDeletedEntries($book)));
    }

    /**
     * Copies of the deleted page, deleted after it.
     */
    #[WritesRecords('More deleted pages than a test has time to make.')]
    private function seedDeletedPages(string $pageId, int $count): void
    {
        $row = (array) DB::table('book_pages')->where('id', $pageId)->first();
        $deletedAt = Carbon::parse($row['deleted_at']);
        $rows = [];

        foreach (range(1, $count) as $offset) {
            $rows[] = array_replace($row, [
                'id' => strtolower((string) Str::ulid()),
                'deleted_at' => $deletedAt->addSecond()->toDateTimeString(),
            ]);
        }

        DB::table('book_pages')->insert($rows);
    }

    /**
     * The ids of every deleted entry of the book, page by page.
     *
     * @return list<string>
     */
    private function idsOfDeletedEntries(Book $book): array
    {
        $reader = $this->app->make(DeletedEntryReader::class);
        $ids = [];

        foreach (range(1, 11) as $page) {
            $entries = $reader->pageOf($book, $page, [])->entries;
            $ids = [...$ids, ...array_column($entries, 'id')];
        }

        return $ids;
    }

    public function test_a_deleted_page_says_who_deleted_it_and_what_stands_close_to_it(): void
    {
        $actor = $this->actor();

        $book = $this->book(['Bookings']);

        [$first, $gone, $last] = array_map(
            fn (string $title): BookPage => $this->page($book, 'Bookings', $title),
            ['Slots', 'Repairs', 'Changes'],
        );

        $this->dispatch(new DeleteBookPageCommand($gone->id));

        $this->get($gone->address())->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('pageState.deletion.name', $actor->name())
            ->where('pageState.deletion.nearPages.0.href', $first->address())
            ->where('pageState.deletion.nearPages.1.href', $last->address())
            ->has('contents.chapters.0.pages', 2)
            ->where('article.previous.href', $first->address())
            ->where('article.next.href', $last->address())
            ->etc());
    }
}
