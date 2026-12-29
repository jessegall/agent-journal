<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReleaseOfflineTasks;

use Domain\Tasks\Commands\TaskCommand;

/**
 * Takes back the open and started tasks of an agent that is gone for long.
 *
 * @extends TaskCommand<null>
 */
final readonly class ReleaseOfflineTasksCommand extends TaskCommand
{
    public function __construct(public string $actorId) {}
}
