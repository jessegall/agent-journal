<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Support;

use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Data\BookContentsData;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;

/**
 * Seeds a book of the signed-in actor, and pages in it.
 */
trait SeedsBooks
{
    /**
     * What a seeded book is about.
     */
    private const string SUMMARY = 'How the shop plans its repairs.';

    /**
     * What a seeded page says.
     */
    private const string TEXT = 'It fits, or not.';

    /**
     * A new book with the chapters.
     *
     * @param  list<string>  $chapters
     * @return Book
     */
    private function book(array $chapters = ['Bookings', 'Workbench']): Book
    {
        $data = CreateBookData::new('Planner', summary: self::SUMMARY, chapters: $chapters);

        return Book::query()->findOrFail($this->dispatch(new CreateBookCommand($data))->id);
    }

    /**
     * A new page at the end of the chapter with the title.
     */
    private function page(Book $book, string $chapter, string $title, string $body = self::TEXT): BookPage
    {
        $data = CreateBookPageData::new($title, $body);
        $command = new CreateBookPageCommand($book->id, $this->chapterId($book, $chapter), $data);

        return BookPage::query()->findOrFail($this->dispatch($command)->id);
    }

    /**
     * The id of the chapter with the title.
     */
    private function chapterId(Book $book, string $title): string
    {
        return $book->chapters()->where('title', $title)->sole()->id;
    }

    /**
     * The titles of the pages in reading order, by the title of their chapter.
     *
     * @return array<string, list<string>>
     */
    private function contentsOf(Book $book): array
    {
        $chapters = [];

        foreach (BookContentsData::fromBook($book)->chapters as $chapter) {
            $chapters[$chapter->title] = array_column($chapter->pages, 'title');
        }

        return $chapters;
    }
}
