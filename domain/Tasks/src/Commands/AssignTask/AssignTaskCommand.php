<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AssignTask;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;

/**
 * Gives a task to a user, an agent or anyone, and notifies an agent that gets it.
 *
 * @extends TaskCommand<TaskResource>
 */
final readonly class AssignTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public AssignTaskData $data,
    ) {}
}
