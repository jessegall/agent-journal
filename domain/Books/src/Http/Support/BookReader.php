<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingChapterData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Data\Reading\ReadingMark;
use App\Http\Support\ReadingText;
use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Data\BookCoverChapterData;
use Domain\Books\Data\BookPageStateData;
use Domain\Books\Data\BookProgressData;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Illuminate\Support\Collection;

/**
 * Makes a book ready for the reading screen: its contents, and one page of it with those before and after it.
 */
final readonly class BookReader
{
    public function __construct(private BookFactsReader $facts, private BookNewsReader $news) {}

    /**
     * The chapters on the cover of the book, each page with what is new on it.
     *
     * @param  Book  $book
     * @return list<BookCoverChapterData>
     */
    public function coverOf(Book $book): array
    {
        $news = $this->news->newsIn($book);

        return $book->allChaptersWithPages()->toBase()
            ->map(static fn (BookChapter $chapter): BookCoverChapterData => BookCoverChapterData::ofChapter($chapter, $news))
            ->values()
            ->all();
    }

    /**
     * Where the viewer was in the book, and what is new in it.
     */
    public function progressIn(Book $book): BookProgressData
    {
        $newPages = $this->newPagesOf($book);
        $address = static fn (BookPage $page): string => $page->address();

        return BookProgressData::from([
            'lastReadHref' => $this->news->lastReadIn($book)->map($address),
            'newCount' => count($newPages),
            'firstNewHref' => Option::fromArraysValue($newPages, 0)->map($address),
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
        $news = $this->news->newsIn($book);
        $hasNews = static fn (BookPage $page): bool => array_key_exists($page->id, $news);

        return array_values(array_filter(self::pagesOf($book), $hasNews));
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
     * How far the page is, who writes its book and what is open with it.
     *
     * @param  BookPage  $page
     * @param  Option<BookPagePanel>  $panel
     * @return BookPageStateData
     */
    public function stateOf(BookPage $page, Option $panel): BookPageStateData
    {
        $values = [$page->book_id, $page->id];

        return BookPageStateData::from([
            'status' => $page->status,
            'writer' => $this->facts->factsOfOne($page->book)->writer,
            'panel' => $panel,
            'news' => Option::fromArraysValue($this->news->newsIn($page->book), $page->id),
            'nextNewHref' => $this->nextNewAfter($page),
            'readHref' => ReaderActionAddress::of(MarkBookPageReadCommand::class, $page->id, ReaderActionAddress::QUIET),
            'href' => $page->address(),
            'commentsHref' => route('books.pages.comments', $values),
            'historyHref' => route('books.pages.history', $values),
            'editHref' => route('books.pages.edit', $values),
        ]);
    }

    /**
     * The chapters of the book with their pages; a chapter whose only page has its own title is that page.
     */
    public function contentsOf(Book $book): ReadingContentsData
    {
        $chapters = array_map($this->entryOf(...), $book->allChaptersWithPages()->values()->all());

        return ReadingContentsData::ofChapters($chapters);
    }

    /**
     * The page to read, under the title of its chapter.
     */
    public function articleOf(Book $book, BookPage $page): ReadingArticleData
    {
        $text = ReadingText::of($page->writtenBody(), static fn (string $address): string => $address);
        $pages = self::pagesOf($book);
        $at = (int) array_search($page->id, array_column($pages, 'id'), true);

        return ReadingArticleData::from([
            'title' => $page->title,
            'blocks' => $text->blocks,
            'outline' => $text->outline,
            'chapter' => $page->chapter->title,
            'summary' => $text->summary,
            'previous' => self::linkAt($pages, $at - 1),
            'next' => self::linkAt($pages, $at + 1),
        ]);
    }

    /**
     * Every page of the book in the order they are read.
     *
     * @param  Book  $book
     * @return list<BookPage>
     */
    private static function pagesOf(Book $book): array
    {
        return $book->allChaptersWithPages()->toBase()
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

        return ReadingChapterData::from([
            'label' => $chapter->title,
            'pages' => $chapter->pagesInOrder->map($this->entryOfPage(...))->all(),
        ]);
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
