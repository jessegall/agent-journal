<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Options\Option;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingChapterData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Support\ReadingText;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Illuminate\Support\Collection;

/**
 * Makes a book ready for the reading screen: its contents, and one page of it with those before and after it.
 */
final readonly class BookReader
{
    /**
     * The chapters of the book with their pages; a chapter whose only page has its own title is that page.
     */
    public function contentsOf(Book $book): ReadingContentsData
    {
        $chapters = array_map(self::entryOf(...), $book->allChaptersWithPages()->values()->all());

        return ReadingContentsData::ofChapters($chapters);
    }

    /**
     * The front of the book: its title and what it is about.
     */
    public function frontOf(Book $book): ReadingArticleData
    {
        return ReadingArticleData::from([
            'title' => $book->title,
            'summary' => $book->summary->map(e(...)),
        ]);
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
    private static function entryOf(BookChapter $chapter): ReadingChapterData
    {
        foreach ($chapter->onlyPageOfItsName() as $page) {
            return ReadingChapterData::from([
                'label' => $chapter->title,
                'href' => $page->address(),
            ]);
        }

        return ReadingChapterData::from([
            'label' => $chapter->title,
            'pages' => $chapter->pagesInOrder->map(self::linkTo(...))->all(),
        ]);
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
