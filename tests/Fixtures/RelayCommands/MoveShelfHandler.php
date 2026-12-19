<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelayCommands;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(MoveShelfCommand::class)]
final readonly class MoveShelfHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Sends a command with the result of the one before it.
     */
    public function handle(MoveShelfCommand $command): Generator
    {
        $count = $this->commands->dispatch(new CountShelfCommand($command->shelfId));

        yield new PackShelfCommand($command->shelfId, $count);
    }
}
