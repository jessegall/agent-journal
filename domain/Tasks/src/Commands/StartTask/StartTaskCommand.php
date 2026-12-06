<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\ReadsTaskTarget;
use Domain\Tasks\TaskCommand;
use Domain\Tasks\TaskTarget;

/**
 * Starts a task for the agent of a session and answers its run number; the start and the push of its state commit
 * together.
 *
 * @extends TaskCommand<int>
 */
#[Authorize(TaskPolicy::class, AccessType::StartTaskRun)]
final readonly class StartTaskCommand extends TaskCommand implements TaskTarget
{
    use ReadsTaskTarget;

    public function __construct(
        public string $taskId,
    ) {}

}
