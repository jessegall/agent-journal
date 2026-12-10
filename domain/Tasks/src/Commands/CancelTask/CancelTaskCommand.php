<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CancelTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Cancels an open, started or blocked task with a reason that is not blank: the user or a main agent any task, another
 * agent only its own run. A caller that read the task names the revision and latest run it read, and a task that moved
 * on since is refused with its current state.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeRun)]
final readonly class CancelTaskCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public string $reason,
        public int|null $expectedRevision = null,
        public int|null $expectedRunNumber = null,
    ) {}

}
