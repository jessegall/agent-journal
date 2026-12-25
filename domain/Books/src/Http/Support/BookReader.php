<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingChapterData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Support\ReadingText;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;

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
        return ReadingContentsData::ofChapters(array_map(self::entryOf(...), self::chaptersOf($book)));
    }

    /**
     * The front of the book: its title and what it is about.
     */
    public function frontOf(Book $book): ReadingArticleData
    {
        return new ReadingArticleData($book->title, [], [], summary: $book->summary->map(e(...)));
    }

    /**
     * The page to read, under the title of its chapter.
     */
    public function articleOf(Book $book, BookPage $page): ReadingArticleData
    {
        $text = ReadingText::of($page->writtenBody(), static fn (string $address): string => $address);
        $pages = array_merge(...array_map(self::pagesIn(...), self::chaptersOf($book)));
        $at = (int) array_search($page->id, array_column($pages, 'id'), true);

        return new ReadingArticleData(
            $page->title,
            $text->blocks,
            $text->outline,
            new Some($page->chapter->title),
            $text->summary,
            previous: self::linkAt($pages, $at - 1),
            next: self::linkAt($pages, $at + 1),
        );
    }

    /**
     * The chapters of the book in their order, each with its pages without their text.
     *
     * @param  Book  $book
     * @return list<BookChapter>
     */
    private static function chaptersOf(Book $book): array
    {
        return $book->chaptersInOrder()->with('pagesInOrder:id,book_id,chapter_id,title')->get()->values()->all();
    }

    /**
     * The pages of the chapter in their order.
     *
     * @param  BookChapter  $chapter
     * @return list<BookPage>
     */
    private static function pagesIn(BookChapter $chapter): array
    {
        return $chapter->pagesInOrder->values()->all();
    }

    /**
     * The chapter in the contents.
     */
    private static function entryOf(BookChapter $chapter): ReadingChapterData
    {
        foreach ($chapter->onlyPageOfItsName() as $page) {
            return new ReadingChapterData($chapter->title, href: new Some($page->address()));
        }

        return new ReadingChapterData($chapter->title, array_map(self::linkTo(...), self::pagesIn($chapter)));
    }

    /**
     * The link to the page at the place; none before the first and after the last.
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
        return new ReadingLinkData($page->title, $page->address());
    }
}
