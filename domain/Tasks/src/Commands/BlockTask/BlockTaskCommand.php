<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BlockTask;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;

/**
 * Blocks a task, with why and with what opens it again.
 *
 * @extends TaskCommand<TaskResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
final readonly class BlockTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public BlockTaskData $data,
    ) {}
}
