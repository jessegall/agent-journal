<?php

declare(strict_types=1);

namespace Domain\Notes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Notes\Commands\MoveNotesOfProject\MoveNotesOfProjectCommand;
use Domain\Notes\Exceptions\NoteRefused;
use Domain\Notes\Models\Note;
use Domain\Projects\Contracts\ProjectRecords;
use Override;

/**
 * The notes of a project, which a user moves elsewhere before the project is deleted.
 */
final readonly class ProjectNoteMover implements ProjectRecords
{
    public function __construct(
        private UserActorType $users,
        private CommandBus $commands,
        private NoteProjectFinder $projects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(string $projectId): Option
    {
        $count = Note::query()->forProject($projectId)->count();

        return Option::when($count > 0, static fn (): string => trans_choice('notes.project_records.question', $count));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leave(string $projectId, Option $destination, Actor $actor): void
    {
        $count = Note::query()->forProject($projectId)->count();

        if ($count === 0) {
            return;
        }

        if ($destination->isEmpty() || ! $this->users->includes($actor)) {
            throw NoteRefused::projectInUse($count);
        }

        $destinationId = $this->destinationFrom($projectId, $destination);

        $this->commands->dispatch(new MoveNotesOfProjectCommand($projectId, $destinationId));
    }

    /**
     * The id of the project the notes go to, none for notes that stay without one; refused for the project they leave.
     *
     * @param  string  $projectId
     * @param  Option<string>  $destination
     * @return Option<string>
     */
    private function destinationFrom(string $projectId, Option $destination = new None()): Option
    {
        $destinationId = $destination->reject(self::NO_PROJECT)->map($this->projects->named(...));

        if ($destinationId->select($projectId)->isDefined()) {
            throw NoteRefused::projectGone();
        }

        return $destinationId;
    }
}
