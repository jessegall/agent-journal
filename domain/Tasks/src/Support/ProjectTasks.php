<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Commands\MoveTasksOfProject\MoveTasksOfProjectCommand;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The tasks of a project, which a user moves elsewhere before the project is deleted.
 */
final readonly class ProjectTasks implements ProjectRecords
{
    public function __construct(private UserActorType $users, private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(string $projectId): Option
    {
        $count = self::unfinishedIn($projectId);

        if ($count === 0) {
            return new None();
        }

        return new Some(trans_choice('tasks.project_records.question', $count));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leave(string $projectId, Option $destination, Actor $actor): void
    {
        $count = self::unfinishedIn($projectId);

        if ($count > 0 && ! $this->isDestinationChosen($actor, $destination)) {
            throw TaskRefused::projectInUse($count);
        }

        $this->commands->dispatch(
            new MoveTasksOfProjectCommand($projectId, $destination->getOrElse(self::NO_PROJECT)),
        );
    }

    /**
     * Whether a user chose where the tasks go.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $destination
     * @return bool
     */
    private function isDestinationChosen(Actor $actor, Option $destination = new None()): bool
    {
        return $destination->isDefined() && $this->users->includes($actor);
    }

    /**
     * How many tasks of the project have not ended.
     */
    private static function unfinishedIn(string $projectId): int
    {
        return Task::query()->ofProject($projectId)->notEnded()->count();
    }
}
