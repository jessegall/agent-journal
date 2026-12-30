<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\CreateNote;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Notes\Data\CreateNoteData;
use Domain\Notes\Jobs\ShowNewNote;
use Domain\Notes\Models\Note;
use Domain\Notes\Support\NoteProjectFinder;
use Generator;

#[Handles(CreateNoteCommand::class)]
final readonly class CreateNoteHandler extends CommandHandler
{
    public function __construct(private NoteProjectFinder $projects) {}

    /**
     * Creates the note in the project the writer names, outside every one, or in the project the writer works in, and
     * shows it in the chat of that work.
     *
     * @param  Actor  $actor
     * @param  CreateNoteData  $data
     * @return Generator<int, ShowNewNote, mixed, Note>
     */
    public function handle(Actor $actor, CreateNoteData $data): Generator
    {
        $projectId = $this->projectIdOf($data, $actor);

        $note = Note::create($actor, $projectId, $data);

        yield new ShowNewNote($note->id);

        return $note;
    }

    /**
     * The project the note belongs to.
     *
     * @param  CreateNoteData  $data
     * @param  Actor  $actor
     * @return Option<string>
     */
    private function projectIdOf(CreateNoteData $data, Actor $actor): Option
    {
        if ($data->project->isDefined()) {
            return $data->project->flatMap($this->projects->chosen(...));
        }

        return new Some($this->projects->ofWork($actor));
    }
}
