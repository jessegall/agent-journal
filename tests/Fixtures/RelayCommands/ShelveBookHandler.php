<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelayCommands;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(ShelveBookCommand::class)]
final readonly class ShelveBookHandler extends CommandHandler
{
    /**
     * Shelves the book, then sends the count of its shelf.
     */
    public function handle(Book $book, ShelveBookCommand $command): Generator
    {
        $book->shelve($command->shelfId);

        yield new CountShelfCommand($command->shelfId);
    }
}
