<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

/**
 * Creates an open task with the next task number.
 *
 * @extends TaskCommand<TaskResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreateTaskCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  Option<string>  $inboxId
     */
    public function __construct(
        public CreateTaskData $data,
        public Option $inboxId = new None(),
    ) {}
}
