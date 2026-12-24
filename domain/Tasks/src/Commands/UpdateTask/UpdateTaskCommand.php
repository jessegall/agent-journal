<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UpdateTask;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;

/**
 * Changes a task's title, brief, status or outcome.
 *
 * @extends TaskCommand<TaskResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class UpdateTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public UpdateTaskData $data,
    ) {}
}
