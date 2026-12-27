<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\DeleteNote;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notes\Models\Note;

#[Handles(DeleteNoteCommand::class)]
final readonly class DeleteNoteHandler extends CommandHandler
{
    /**
     * Deletes the note.
     */
    public function handle(DeleteNoteCommand $command, Note $note): void
    {
        $note->delete();
    }
}
