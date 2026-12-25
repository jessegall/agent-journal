<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBookPage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;

#[Handles(MoveBookPageCommand::class)]
final readonly class MoveBookPageHandler extends CommandHandler
{
    /**
     * Moves the page within its book.
     *
     * @param  Book  $book
     * @param  BookPage  $page
     * @param  Option<BookChapter>  $chapter
     * @param  Option<BookPage>  $previous
     * @return BookPage
     */
    public function handle(
        Book $book,
        BookPage $page,
        Option $chapter = new None(),
        Option $previous = new None(),
    ): BookPage {
        $book->movePage($page, $chapter, $previous);

        return $page;
    }
}
