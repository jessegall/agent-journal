<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReleaseTasks;

use Domain\Tasks\Commands\TaskCommand;

/**
 * Takes the tasks of an actor that is gone away from it, so they wait for a user to give them to somebody.
 *
 * @extends TaskCommand<null>
 */
final readonly class ReleaseTasksCommand extends TaskCommand
{
    public function __construct(public string $actorId, public bool $reopensWork = false) {}
}
