<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RemoveTaskDependency;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Removes a task's wait on another; the wait's history keeps that it was there.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::Update)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class RemoveTaskDependencyCommand extends TaskCommand
{
    public function __construct(
        public string $dependentTaskId,
        public string $prerequisiteTaskId,
    ) {}
}
