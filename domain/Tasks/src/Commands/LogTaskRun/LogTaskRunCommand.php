<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\LogTaskRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Adds a line to the log of the caller's current run of a task, kept against that run as it is now.
 *
 * @extends TaskCommand<RecordIdentity>
 */
#[HandledBy(LogTaskRunHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::ChangeTaskRun)]
final readonly class LogTaskRunCommand extends TaskCommand
{
    public function __construct(
        public string $taskId,
        public int $runNumber,
        #[Max(Task::NOTE_CHARACTER_LIMIT)]
        public string $text,
    ) {}

}
