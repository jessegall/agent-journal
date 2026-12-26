<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AssignManyTasks;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\AssignedTasksData;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Models\Task;

/**
 * Gives several tasks at once to a user, an agent or anyone: all of them, or none when one is refused.
 *
 * @extends TaskCommand<AssignedTasksData>
 */
final readonly class AssignManyTasksCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  list<string>  $taskIds
     * @param  AssignTaskData  $data
     */
    public function __construct(
        #[Target(Task::class)]
        public array $taskIds,
        public AssignTaskData $data,
    ) {}
}
