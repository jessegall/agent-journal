<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerChildReads;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Options\Option;

/**
 * Moves a book, looking it up itself.
 */
#[Handles(MoveBookCommand::class)]
final readonly class MoveBookHandler
{
    /**
     * The book that was moved.
     */
    public function handle(MoveBookCommand $command, Shelf $shelf): Book
    {
        $book = $shelf->getBook($command->bookId);
        $after = $command->afterBookId->map($shelf->getBook(...));

        $room = $shelf->getRoom($command->roomId);

        return $shelf->move($room, $book, $after, $shelf->getBook('first'));
    }
}
