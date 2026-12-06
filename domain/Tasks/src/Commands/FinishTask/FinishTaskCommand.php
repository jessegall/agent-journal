<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FinishTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Finishes the caller's current run of a task with a result note; the task's work ends on every stack.
 *
 * @extends Command<null>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class FinishTaskCommand extends Command implements RecordCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        #[Max(Task::NOTE_CHARACTER_LIMIT)]
        public string $note,
        public int|null $expectedRevision = null,
    ) {}

    public function subject(): Task
    {
        return TaskResolver::byId($this->taskId)->locked()->one()->resolve();
    }
}
