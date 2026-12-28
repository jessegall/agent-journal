<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\DeleteTask;

use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Deletes a task with its log.
 *
 * @extends TaskCommand<null>
 */
#[DeletesWork(Task::class)]
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeleteTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
    ) {}
}
