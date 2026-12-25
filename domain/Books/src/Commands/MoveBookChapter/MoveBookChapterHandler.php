<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBookChapter;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;

#[Handles(MoveBookChapterCommand::class)]
final readonly class MoveBookChapterHandler extends CommandHandler
{
    /**
     * Puts the chapter after the other one, with its pages.
     *
     * @param  Book  $book
     * @param  BookChapter  $chapter
     * @param  Option<BookChapter>  $previous
     * @return BookChapter
     */
    public function handle(Book $book, BookChapter $chapter, Option $previous = new None()): BookChapter
    {
        $chapter->moveAfter($book, $previous);

        return $chapter;
    }
}
