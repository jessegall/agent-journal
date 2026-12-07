<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Scripts\Contracts\ScriptAvailable;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\ReadsTaskTarget;
use Domain\Tasks\TaskCommand;
use Domain\Tasks\TaskTarget;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Adds a line to the log of the caller's current run of a task, kept against that run as it is now.
 *
 * @extends TaskCommand<RecordIdentity>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class LogTaskRunCommand extends TaskCommand implements ScriptAvailable, TaskTarget
{
    use ReadsTaskTarget;

    public function __construct(
        public string $taskId,
        public int $runNumber,
        #[Max(Task::NOTE_CHARACTER_LIMIT)]
        public string $text,
    ) {}

}
