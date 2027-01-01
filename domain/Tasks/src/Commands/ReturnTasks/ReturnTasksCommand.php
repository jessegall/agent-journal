<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReturnTasks;

use Domain\Tasks\Commands\TaskCommand;

/**
 * Gives the unfinished tasks of a child agent whose work is over to the agent above it, or only those it never started.
 *
 * @extends TaskCommand<null>
 */
final readonly class ReturnTasksCommand extends TaskCommand
{
    public function __construct(
        public string $childId,
        public string $parentActorId,
        public bool $isUnstartedOnly = false,
    ) {}
}
