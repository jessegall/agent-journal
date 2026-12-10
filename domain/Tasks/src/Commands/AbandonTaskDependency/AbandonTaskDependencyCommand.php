<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AbandonTaskDependency;

use Domain\Tasks\TaskCommand;

/**
 * Drops an agent's own wait to start a task; nothing reads it again.
 *
 * @extends TaskCommand<null>
 *
 * @deprecated
 */
final readonly class AbandonTaskDependencyCommand extends TaskCommand
{
    public function __construct(public string $taskId, public string $waitId) {}
}
