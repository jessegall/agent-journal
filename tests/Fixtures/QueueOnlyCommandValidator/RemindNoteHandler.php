<?php

declare(strict_types=1);

namespace Tests\Fixtures\QueueOnlyCommandValidator;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(RemindNoteCommand::class)]
final readonly class RemindNoteHandler extends CommandHandler
{
    public function handle(RemindNoteCommand $command, Note $note): Generator
    {
        if ($note->isOpen()) {
            $id = $command->noteId;

            yield new RemindLater($id);
        }

        return $note;
    }
}
