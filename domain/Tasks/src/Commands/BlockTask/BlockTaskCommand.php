<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BlockTask;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Blocks the caller's current started run of a task with the reason it waits, not blank; the task's work ends on every
 * stack. A blocked task is not blocked a second time.
 *
 * @extends Command<null>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class BlockTaskCommand extends Command implements RecordCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        #[Required, Max(Task::NOTE_CHARACTER_LIMIT), Regex('/\S/')]
        public string $reason,
    ) {}

    public function subject(): Task
    {
        return TaskResolver::byId($this->taskId)->locked()->one()->resolve();
    }
}
