<?php

declare(strict_types=1);

namespace Domain\Books\Commands\UpdateBook;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Data\UpdateBookData;
use Domain\Books\Models\Book;

#[Handles(UpdateBookCommand::class)]
final readonly class UpdateBookHandler extends CommandHandler
{
    /**
     * Updates the book with the given changes.
     */
    public function handle(Book $book, UpdateBookData $data): Book
    {
        $book->updateWith($data);

        return $book;
    }
}
