<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelayCommands;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(ShelveBooksCommand::class)]
final readonly class ShelveBooksHandler extends CommandHandler
{
    /**
     * Sends a command per book, and nothing else.
     */
    public function handle(ShelveBooksCommand $command): Generator
    {
        foreach ($command->bookIds as $bookId) {
            yield new ShelveBookCommand($bookId, $command->shelfId);
        }

        yield new CountShelfCommand($command->shelfId);
    }
}
