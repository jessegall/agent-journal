<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueueOnlyCommandValidator;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(CloseNoteCommand::class)]
final readonly class CloseNoteHandler extends CommandHandler
{
    public function handle(CloseNoteCommand $command, Note $note): Generator
    {
        $note->close();

        yield new RemindLater($command->noteId);

        return $note;
    }
}
