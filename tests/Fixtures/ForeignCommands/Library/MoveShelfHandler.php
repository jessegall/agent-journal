<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignCommands\Library;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;
use Tests\Fixtures\ForeignCommands\Readers\UpdateReaderCommand;

#[Handles(MoveShelfCommand::class)]
final readonly class MoveShelfHandler extends CommandHandler
{
    public function handle(MoveShelfCommand $command): Generator
    {
        yield new UpdateReaderCommand($command->shelfId);
    }
}
