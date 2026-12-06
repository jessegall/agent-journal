<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use App\Scripts\Contracts\ScriptAvailable;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Resolvers\TaskResolver;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Adds a line to the log of the caller's current run of a task, kept against that run as it is now.
 *
 * @extends Command<string>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class LogTaskRunCommand extends Command implements RecordCommand, ScriptAvailable
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        #[Max(Task::NOTE_CHARACTER_LIMIT)]
        public string $text,
    ) {}

    public function subject(): Task
    {
        return TaskResolver::byId($this->taskId)->locked()->one()->resolve();
    }
}
