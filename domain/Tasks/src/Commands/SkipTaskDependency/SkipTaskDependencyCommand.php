<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\SkipTaskDependency;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Skips a task's wait on another with the reason it no longer has to wait, for whoever may resolve the waiting task.
 *
 * @extends TaskCommand<null>
 */
#[HandledBy(SkipTaskDependencyHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::Admin)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class SkipTaskDependencyCommand extends TaskCommand
{
    public function __construct(
        public string $dependentTaskId,
        public string $prerequisiteTaskId,
        #[Required, Min(1), Max(Task::NOTE_CHARACTER_LIMIT)]
        public string $reason,
    ) {}
}
