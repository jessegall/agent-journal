<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBookChapter;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;

#[Handles(CreateBookChapterCommand::class)]
final readonly class CreateBookChapterHandler extends CommandHandler
{
    /**
     * Adds the chapter after the other one, or at the end.
     *
     * @param  Book  $book
     * @param  BookChapterData  $data
     * @param  Option<BookChapter>  $previous
     * @return BookChapter
     */
    public function handle(Book $book, BookChapterData $data, Option $previous = new None()): BookChapter
    {
        return $book->addChapter($data, $previous);
    }
}
