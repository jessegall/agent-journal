<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignCommands\Library;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;
use Tests\Fixtures\ForeignCommands\Letters\CreateLetterCommand;
use Tests\Fixtures\ForeignCommands\Readers\UpdateReaderCommand;

#[Handles(UpdateShelfCommand::class)]
final readonly class UpdateShelfHandler extends CommandHandler
{
    public function handle(UpdateShelfCommand $command): Generator
    {
        yield new UpdateReaderCommand($command->shelfId);

        yield new CreateLetterCommand($command->shelfId);
    }
}
