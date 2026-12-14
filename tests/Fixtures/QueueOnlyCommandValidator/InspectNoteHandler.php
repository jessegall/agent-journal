<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueueOnlyCommandValidator;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(InspectNoteCommand::class)]
final readonly class InspectNoteHandler extends CommandHandler
{
    public function handle(InspectNoteCommand $command): Generator
    {
        yield new RemindLater($command->noteId);
    }
}
