<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignCommands\Library;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;
use Tests\Fixtures\ForeignCommands\Letters\CreateLetterCommand;
use Tests\Fixtures\ForeignCommands\Readers\CreateReaderCommand;

#[Handles(CreateLibraryCommand::class)]
final readonly class CreateLibraryHandler extends CommandHandler
{
    public function handle(CreateLibraryCommand $command): Generator
    {
        yield new CreateReaderCommand($command->shelfId);

        yield new CreateLetterCommand($command->shelfId);
    }
}
