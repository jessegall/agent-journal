<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerChildren;

use App\Engine\Bus\Attributes\Handles;

/**
 * Moves the book.
 */
#[Handles(MoveBookCommand::class)]
final readonly class MoveBookHandler
{
    /**
     * The book that was moved.
     */
    public function handle(MoveBookCommand $command, Shelf $shelf, Book $book): Book
    {
        $book->moveTo($command->place);

        return $book;
    }
}
