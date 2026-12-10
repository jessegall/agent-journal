<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BlockTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Blocks the caller's current started run of a task with the reason it waits, not blank; the task's work ends on every
 * stack. A blocked task is not blocked a second time.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeRun)]
final readonly class BlockTaskCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        public string $reason,
    ) {}

}
