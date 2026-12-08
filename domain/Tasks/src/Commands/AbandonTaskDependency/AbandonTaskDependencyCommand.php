<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AbandonTaskDependency;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Drops an agent's own wait to start a task; nothing reads it again.
 *
 * @extends TaskCommand<null>
 */
#[HandledBy(AbandonTaskDependencyHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::ChangeStartWaits)]
final readonly class AbandonTaskDependencyCommand extends TaskCommand
{
    public function __construct(public string $taskId, public string $waitId) {}
}
