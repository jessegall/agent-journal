<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartNextTask;

use App\Engine\Options\Option;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Resources\TaskResource;

/**
 * Starts the next open task the agent has by itself; it never takes one, and does nothing while the agent has another
 * started.
 *
 * @extends TaskCommand<Option<TaskResource>>
 */
final readonly class StartNextTaskCommand extends TaskCommand
{
    public function __construct(public string $actorId) {}
}
