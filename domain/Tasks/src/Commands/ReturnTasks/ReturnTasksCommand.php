<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReturnTasks;

use Domain\Tasks\Commands\TaskCommand;

/**
 * Gives the unfinished tasks of a subagent whose work is over to the agent above it.
 *
 * @extends TaskCommand<null>
 */
final readonly class ReturnTasksCommand extends TaskCommand
{
    public function __construct(public string $subagentId, public string $parentActorId) {}
}
