<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartNextTask;

use App\Engine\Options\Option;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Resources\TaskResource;

/**
 * Starts the agent's next open task by itself, taking one nobody has when that is next; nothing while it has another
 * started.
 *
 * @extends TaskCommand<Option<TaskResource>>
 */
final readonly class StartNextTaskCommand extends TaskCommand
{
    public function __construct(public string $actorId) {}
}
