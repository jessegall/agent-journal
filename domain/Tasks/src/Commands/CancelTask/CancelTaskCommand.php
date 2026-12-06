<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CancelTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\RecordCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\TaskCommand;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Cancels an open, started or blocked task with a reason that is not blank: the user or a main agent any task, another
 * agent only its own run. A caller that read the task names the revision and latest run it read, and a task that moved
 * on since is refused with its current state.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class CancelTaskCommand extends TaskCommand implements RecordCommand
{
    public function __construct(
        public string $taskId,
        #[Required, Max(Task::NOTE_CHARACTER_LIMIT), Regex('/\S/')]
        public string $reason,
        public int|null $expectedRevision = null,
        public int|null $expectedRunNumber = null,
    ) {}

    public function target(): Task
    {
        return TaskResolver::locking()->oneById($this->taskId)->resolve();
    }
}
