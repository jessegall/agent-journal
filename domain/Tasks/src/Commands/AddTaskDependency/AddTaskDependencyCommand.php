<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AddTaskDependency;

use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\TaskCommand;

/**
 * Makes a task wait on another: it is not ready until the other is finished or the wait is skipped.
 *
 * @extends TaskCommand<RecordIdentity>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class AddTaskDependencyCommand extends TaskCommand
{
    public function __construct(
        public string $dependentTaskId,
        public string $prerequisiteTaskId,
    ) {}
}
