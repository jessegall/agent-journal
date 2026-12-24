<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MoveTask;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\MoveTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;

/**
 * Moves a task to another project, or to none; who has it and its number stay.
 *
 * @extends TaskCommand<TaskResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class MoveTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public MoveTaskData $data,
    ) {}
}
