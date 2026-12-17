<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelayCommands;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(CountShelfCommand::class)]
final readonly class CountShelfHandler extends CommandHandler
{
    /**
     * Sends the job that counts the shelf's books.
     */
    public function handle(CountShelfCommand $command): Generator
    {
        yield new CountShelfBooks($command->shelfId);
    }
}
