<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\RecordCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\TaskCommand;

/**
 * Starts a task for the agent of a session and answers its run number; the start and the push of its state commit
 * together.
 *
 * @extends TaskCommand<int>
 */
#[Authorize(TaskPolicy::class, AccessType::StartTaskRun)]
final readonly class StartTaskCommand extends TaskCommand implements RecordCommand
{
    public function __construct(
        public string $taskId,
    ) {}

    public function target(): Task
    {
        return TaskResolver::forId($this->taskId)->one()->resolve();
    }
}
