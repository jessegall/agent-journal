<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\DeleteNote;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notes\Jobs\UndockNote;
use Domain\Notes\Models\Note;
use Generator;

#[Handles(DeleteNoteCommand::class)]
final readonly class DeleteNoteHandler extends CommandHandler
{
    /**
     * Deletes the note and takes it out of every dock.
     *
     * @param  DeleteNoteCommand  $command
     * @param  Note  $note
     * @return Generator<int, UndockNote>
     */
    public function handle(DeleteNoteCommand $command, Note $note): Generator
    {
        $note->delete();

        yield new UndockNote($command->noteId);
    }
}
