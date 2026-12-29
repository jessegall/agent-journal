<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReturnUnbegunTask;

use App\Engine\Bus\Attributes\Target;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Takes back a task an agent was handed and did not begin.
 *
 * @extends TaskCommand<null>
 */
final readonly class ReturnUnbegunTaskCommand extends TaskCommand
{
    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public string $actorId,
        public int $holderRevision,
    ) {}
}
