<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\SettleStartedTasks;

use Domain\Tasks\Commands\TaskCommand;

/**
 * Wakes an agent once for the tasks it left started, and takes back those it left standing after that.
 *
 * @extends TaskCommand<null>
 */
final readonly class SettleStartedTasksCommand extends TaskCommand
{
    public function __construct(public string $actorId) {}
}
