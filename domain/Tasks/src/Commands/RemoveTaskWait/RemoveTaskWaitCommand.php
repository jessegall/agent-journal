<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RemoveTaskWait;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Takes away one wait of a blocked task.
 *
 * @extends TaskCommand<null>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class RemoveTaskWaitCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public string $waitId,
    ) {}
}
