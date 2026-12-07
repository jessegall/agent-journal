<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Starts a task for the agent of a session and answers its run number; the start and the push of its state commit
 * together.
 *
 * @extends TaskCommand<int>
 */
#[HandledBy(StartTaskHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::StartTaskRun)]
final readonly class StartTaskCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
    ) {}

}
