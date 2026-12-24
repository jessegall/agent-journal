<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\UpdateNote;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Notes\Models\Note;
use Domain\Notes\Support\NoteProjectFinder;

#[Handles(UpdateNoteCommand::class)]
final readonly class UpdateNoteHandler extends CommandHandler
{
    public function __construct(private NoteProjectFinder $projects) {}

    /**
     * Updates the note with the given changes, and writes down who changed it.
     */
    public function handle(Note $note, Actor $actor, UpdateNoteData $data): Note
    {
        $projectId = $data->project->map($this->projects->named(...));

        $note->updateWith($actor, $projectId, $data);

        return $note;
    }
}
