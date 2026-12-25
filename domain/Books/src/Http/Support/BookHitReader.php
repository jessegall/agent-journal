<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Help\WordStartMatcher;
use App\Http\Data\Reading\ReadingHitGroupData;
use App\Http\Dto\SearchedPage;
use App\Http\Support\ReadingHitReader;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;

/**
 * Finds the words somebody types in the pages of one book.
 */
final readonly class BookHitReader
{
    public function __construct(private ReadingHitReader $hits) {}

    /**
     * What holds the words, in one group for the whole book.
     */
    public function groupWith(Book $book, string $words): ReadingHitGroupData
    {
        $pages = $book->pagesInReadingOrder()->map(self::searched(...))->values()->all();

        return ReadingHitGroupData::from([
            'label' => $book->title,
            'hits' => $this->hits->hitsIn($pages, WordStartMatcher::of($words)),
        ]);
    }

    /**
     * The page to search.
     */
    private static function searched(BookPage $page): SearchedPage
    {
        return new SearchedPage($page->title, $page->writtenBody(), $page->address());
    }
}
