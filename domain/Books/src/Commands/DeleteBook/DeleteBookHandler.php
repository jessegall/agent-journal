<?php

declare(strict_types=1);

namespace Domain\Books\Commands\DeleteBook;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\Book;

#[Handles(DeleteBookCommand::class)]
final readonly class DeleteBookHandler extends CommandHandler
{
    /**
     * Deletes the book.
     */
    public function handle(Book $book): void
    {
        $book->delete();
    }
}
