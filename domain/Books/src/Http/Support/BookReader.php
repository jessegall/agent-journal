<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\OutlineEntryData;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingChapterData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Data\Reading\ReadingMark;
use App\Http\Support\ReadingText;
use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Contracts\WriterChatSource;
use Domain\Books\Data\BookCoverChapterData;
use Domain\Books\Data\BookPageDeletionData;
use Domain\Books\Data\BookPageStateData;
use Domain\Books\Data\BookProgressData;
use Domain\Books\Data\WriterChatData;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;

/**
 * Makes a book ready for the reading screen: its contents, and one page of it with those before and after it.
 */
final readonly class BookReader
{
    /**
     * How many pages are shown that stand close to a deleted one.
     */
    private const int NEAR_PAGES = 3;

    public function __construct(
        private BookFactsReader $facts,
        private BookNewsReader $news,
        private Journal $journal,
        private DeletedEntryReader $deleted,
        private Router $routes,
    ) {}

    /**
     * The chat of the viewer with the writer of the book; none without one.
     *
     * @param  Book  $book
     * @return Option<WriterChatData>
     */
    public function writerChatOf(Book $book): Option
    {
        $sources = $this->journal->extensions()->implementing(WriterChatSource::class)->make();

        foreach ($sources as $source) {
            return $source->chatWith($book->actor_id, $this->facts->factsOfOne($book)->writer);
        }

        return new None();
    }

    /**
     * The chapters on the cover of the book, each page with what is new on it.
     *
     * @param  Book  $book
     * @return list<BookCoverChapterData>
     */
    public function coverOf(Book $book): array
    {
        $news = $this->news->newsIn($book);

        return self::chaptersOf($book)->toBase()
            ->map(BookCoverChapterData::ofChapter(?, $news))
            ->values()
            ->all();
    }

    /**
     * The chapters beside the cover of a long book; none for one whose cover shows them at a glance.
     *
     * @param  Book  $book
     * @return list<OutlineEntryData>
     */
    public function outlineOf(Book $book): array
    {
        if (! ReadingContentsData::isLong(count(self::pagesOf($book)))) {
            return [];
        }

        return self::chaptersOf($book)->toBase()
            ->map(self::outlineEntryOf(...))
            ->values()
            ->all();
    }

    /**
     * Where the viewer was in the book, and what is new in it.
     */
    public function progressIn(Book $book): BookProgressData
    {
        $newPages = $this->newPagesOf($book);

        return BookProgressData::from([
            'lastReadHref' => $this->news->lastReadIn($book)->map(self::addressOf(...)),
            'newCount' => count($newPages),
            'firstNewHref' => Option::fromArraysValue($newPages, 0)->map(self::addressOf(...)),
        ]);
    }

    /**
     * The pages of the book with something new for its viewer, in the order they are read.
     *
     * @param  Book  $book
     * @return list<BookPage>
     */
    private function newPagesOf(Book $book): array
    {
        $pages = array_column(self::pagesOf($book), null, 'id');

        return array_values(array_intersect_key($pages, $this->news->newsIn($book)));
    }

    /**
     * Where the page is read.
     */
    private static function addressOf(BookPage $page): string
    {
        return $page->address();
    }

    /**
     * The chapter as a line beside the cover, which leads to where it stands there.
     */
    private static function outlineEntryOf(BookChapter $chapter): OutlineEntryData
    {
        return OutlineEntryData::from([
            'level' => 1,
            'text' => $chapter->title,
            'anchor' => $chapter->id,
        ]);
    }

    /**
     * Where the next page with something new is, after this one and then from the start; none when no other page has any.
     *
     * @param  BookPage  $page
     * @return Option<string>
     */
    private function nextNewAfter(BookPage $page): Option
    {
        $pages = self::pagesOf($page->book);
        $at = (int) array_search($page->id, array_column($pages, 'id'), true);
        $news = $this->news->newsIn($page->book);

        foreach ([...array_slice($pages, $at + 1), ...array_slice($pages, 0, $at)] as $other) {
            if (array_key_exists($other->id, $news)) {
                return new Some($other->address());
            }
        }

        return new None();
    }

    /**
     * The address of a page with its comments; none while the domain that keeps them is off.
     *
     * @param  list<string>  $values
     * @return Option<string>
     */
    private function commentsHrefOf(array $values): Option
    {
        if (! $this->routes->has('books.pages.comments')) {
            return new None();
        }

        return new Some(route('books.pages.comments', $values));
    }

    /**
     * How far the page is, who writes its book and what is open with it.
     *
     * @param  BookPage  $page
     * @param  Option<BookPagePanel>  $panel
     * @return BookPageStateData
     */
    public function stateOf(BookPage $page, Option $panel = new None()): BookPageStateData
    {
        $values = [$page->book_id, $page->id];
        $facts = $this->facts->factsOfOne($page->book);
        $news = Option::fromArraysValue($this->news->newsIn($page->book), $page->id);
        $readHref = ReaderActionAddress::of(MarkBookPageReadCommand::class, $page->id, ReaderActionAddress::QUIET);

        return BookPageStateData::builder()
            ->status($page->status)
            ->writer($facts->writer)
            ->menu($facts->menu)
            ->bookTitle($page->book->title)
            ->bookHref($page->book->address())
            ->panel($panel)
            ->deletion($this->deletionOf($page))
            ->writerChat($this->writerChatOf($page->book))
            ->news($news)
            ->nextNewHref($this->nextNewAfter($page))
            ->readHref($readHref)
            ->href($page->address())
            ->commentsHref($this->commentsHrefOf($values))
            ->historyHref(route('books.pages.history', $values))
            ->editHref(route('books.pages.edit', $values))
            ->build();
    }

    /**
     * The chapters of the book with their pages; a chapter whose only page has its own title is that page.
     */
    public function contentsOf(Book $book): ReadingContentsData
    {
        $chapters = array_map($this->entryOf(...), self::chaptersOf($book)->values()->all());

        return ReadingContentsData::ofChapters($chapters);
    }

    /**
     * The page to read, under the title of its chapter.
     */
    public function articleOf(Book $book, BookPage $page): ReadingArticleData
    {
        $text = ReadingText::of($page->writtenBody(), static fn (string $address): string => $address);
        $pages = self::pagesOf($book);
        $at = self::countBefore($page, $pages);
        $next = $page->deleted_at->isDefined() ? $at : $at + 1;

        return ReadingArticleData::from([
            'title' => $page->title,
            'blocks' => $text->blocks,
            'outline' => $text->outline,
            'chapter' => $this->headingOf($page, count($pages)),
            'summary' => $text->summary,
            'previous' => self::linkAt($pages, $at - 1),
            'next' => self::linkAt($pages, $next),
        ]);
    }

    /**
     * What stands above the title of the page: its chapter, or the project of a book of only this page.
     *
     * @param  BookPage  $page
     * @param  int  $pageCount
     * @return Option<string>
     */
    private function headingOf(BookPage $page, int $pageCount): Option
    {
        if ($pageCount === 1) {
            return $this->facts->projectNameOf($page->book);
        }

        return new Some($page->chapter->title);
    }

    /**
     * Who deleted the page and what stands close to where it was; none for a page that stands in its book.
     *
     * @param  BookPage  $page
     * @return Option<BookPageDeletionData>
     */
    private function deletionOf(BookPage $page): Option
    {
        return $page->deleted_at->map(function () use ($page): BookPageDeletionData {
            $pages = self::pagesOf($page->book);
            $near = array_slice($pages, max(0, self::countBefore($page, $pages) - 1), self::NEAR_PAGES);

            return BookPageDeletionData::from([
                'name' => $this->deleted->deleterOf($page),
                'time' => $this->deleted->timeOf($page),
                'putBackHref' => ReaderActionAddress::of(PutBackBookPageCommand::class, $page->book_id, [
                    'page' => $page->id,
                    ...ReaderActionAddress::QUIET,
                ]),
                'nearPages' => $near,
            ]);
        });
    }

    /**
     * How many of the pages are read before the page, which is not among them when it is deleted.
     *
     * @param  BookPage  $page
     * @param  list<BookPage>  $pages
     * @return int
     */
    private static function countBefore(BookPage $page, array $pages): int
    {
        $positions = array_map(self::positionOf(...), $pages);
        $position = self::positionOf($page);

        return count(array_filter($positions, static fn (array $other): bool => $other < $position));
    }

    /**
     * Where the page stands in its book, to compare it with another: its chapter, its position there and its id.
     *
     * @param  BookPage  $page
     * @return list<int|string>
     */
    private static function positionOf(BookPage $page): array
    {
        return [$page->chapter->position, $page->position, $page->id];
    }

    /**
     * The chapters of the book with their pages, each of which has the book at hand.
     *
     * @param  Book  $book
     * @return Collection<int, BookChapter>
     */
    private static function chaptersOf(Book $book): Collection
    {
        $chapters = $book->allChaptersWithPages();

        foreach ($chapters as $chapter) {
            $chapter->pagesInOrder->each->setRelation('book', $book);
        }

        return $chapters;
    }

    /**
     * Every page of the book in the order they are read.
     *
     * @param  Book  $book
     * @return list<BookPage>
     */
    private static function pagesOf(Book $book): array
    {
        return self::chaptersOf($book)->toBase()
            ->flatMap(static fn (BookChapter $chapter): Collection => $chapter->pagesInOrder)
            ->values()
            ->all();
    }

    /**
     * The chapter in the contents.
     */
    private function entryOf(BookChapter $chapter): ReadingChapterData
    {
        foreach ($chapter->onlyPageOfItsName() as $page) {
            return ReadingChapterData::from([
                'label' => $chapter->title,
                'href' => $page->address(),
                'mark' => $this->markOf($page),
            ]);
        }

        $pages = $chapter->pagesInOrder->map($this->entryOfPage(...))->all();

        return ReadingChapterData::from([
            'label' => $chapter->title,
            'pages' => $pages,
            'isOpen' => array_any($pages, self::isChanging(...)),
        ]);
    }

    /**
     * Whether the page is being written or new to its viewer, so its chapter stands open.
     */
    private static function isChanging(ReadingLinkData $page): bool
    {
        return $page->mark->filterNot(static fn (ReadingMark $mark): bool => $mark->is(ReadingMark::Planned))->isDefined();
    }

    /**
     * The page in the contents, with its mark.
     */
    private function entryOfPage(BookPage $page): ReadingLinkData
    {
        return ReadingLinkData::from([
            'label' => $page->title,
            'href' => $page->address(),
            'mark' => $this->markOf($page),
        ]);
    }

    /**
     * That the page is still to come or being written, or else that something on it is new to its viewer.
     *
     * @param  BookPage  $page
     * @return Option<ReadingMark>
     */
    private function markOf(BookPage $page): Option
    {
        $hasNews = array_key_exists($page->id, $this->news->newsIn($page->book));

        return $page->status->mark()->orElse(Option::when($hasNews, ReadingMark::New));
    }

    /**
     * The link to the page at the position; none before the first and after the last.
     *
     * @param  list<BookPage>  $pages
     * @param  int  $at
     * @return Option<ReadingLinkData>
     */
    private static function linkAt(array $pages, int $at): Option
    {
        return Option::fromArraysValue($pages, $at)->map(self::linkTo(...));
    }

    /**
     * The link to the page.
     */
    private static function linkTo(BookPage $page): ReadingLinkData
    {
        return ReadingLinkData::from([
            'label' => $page->title,
            'href' => $page->address(),
        ]);
    }
}
