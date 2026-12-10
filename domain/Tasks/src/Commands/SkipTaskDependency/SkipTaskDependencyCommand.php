<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\SkipTaskDependency;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Skips a task's wait on another with the reason it no longer has to wait, for whoever may resolve the waiting task.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::Admin)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class SkipTaskDependencyCommand extends TaskCommand
{
    public function __construct(
        public string $dependentTaskId,
        public string $prerequisiteTaskId,
        public string $reason,
    ) {}
}
