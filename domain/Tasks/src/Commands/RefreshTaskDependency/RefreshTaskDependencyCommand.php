<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RefreshTaskDependency;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Reads an agent's wait to start a task again, so its state knows whether the task can start now; any change to the
 * task or a prerequisite may ask for it.
 *
 * @extends TaskCommand<null>
 */
#[Authorize(TaskPolicy::class, AccessType::ChangeStartWaits)]
final readonly class RefreshTaskDependencyCommand extends TaskCommand
{
    public function __construct(public string $taskId, public string $waitId) {}
}
