<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\ReadNote;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use Domain\Notes\Jobs\MarkNoteRead;
use Domain\Notes\Models\Note;
use Generator;

#[Handles(ReadNoteCommand::class)]
final readonly class ReadNoteHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Gives the note, and marks in the chat of the run that it was read.
     *
     * @param  ReadNoteCommand  $command
     * @param  Note  $note
     * @return Generator<int, MarkNoteRead, mixed, Note>
     */
    public function handle(ReadNoteCommand $command, Note $note): Generator
    {
        yield new MarkNoteRead($command->noteId, $this->run->origin());

        return $note;
    }
}
