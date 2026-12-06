<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\RecordCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\TaskCommand;

/**
 * Keeps an agent's wait to start a task after its start was refused on unfinished prerequisites; it needs the same
 * right as the start it follows.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::StartTaskRun)]
final readonly class RecordTaskStartWaitCommand extends TaskCommand implements RecordCommand
{
    public function __construct(public string $taskId) {}

    public function target(): Task
    {
        return TaskResolver::forId($this->taskId)->one()->resolve();
    }
}
