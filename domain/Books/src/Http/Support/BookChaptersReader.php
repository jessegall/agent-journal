<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the chapters of a book with their pages, once in a request for all parts of the reading screen.
 */
#[Scoped]
final class BookChaptersReader
{
    /**
     * @var array<string, Collection<int, BookChapter>>
     */
    private array $chapters = [];

    /**
     * The chapters of the book with their pages, each page with the book at hand.
     *
     * @param  Book  $book
     * @return Collection<int, BookChapter>
     */
    public function chaptersIn(Book $book): Collection
    {
        return $this->chapters[$book->id] ??= self::readChaptersIn($book);
    }

    /**
     * Asks the database for the chapters of the book and their pages.
     *
     * @param  Book  $book
     * @return Collection<int, BookChapter>
     */
    private static function readChaptersIn(Book $book): Collection
    {
        $chapters = $book->allChaptersWithPages();

        foreach ($chapters as $chapter) {
            $chapter->pagesInOrder->each->setRelation('book', $book);
        }

        return $chapters;
    }
}
