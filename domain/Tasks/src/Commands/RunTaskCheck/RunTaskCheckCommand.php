<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RunTaskCheck;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\RecordCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\TaskCommand;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Makes a process run the caller opened a check of the caller's current run of a task, under the check's name; the
 * run's published result becomes the task's proof once it comes.
 *
 * @extends TaskCommand<string>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class RunTaskCheckCommand extends TaskCommand implements RecordCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        public string $processRunId,
        #[Max(200)]
        public string $operation,
    ) {}

    public function target(): Task
    {
        return TaskResolver::locking()->oneById($this->taskId)->resolve();
    }
}
