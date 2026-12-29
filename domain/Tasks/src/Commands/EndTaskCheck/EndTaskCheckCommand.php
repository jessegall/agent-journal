<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\EndTaskCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Tasks\Commands\TaskCommand;
use Domain\Tasks\Models\Task;

/**
 * Ends a check a task waits on and says why in its log; the task stays blocked.
 *
 * @extends TaskCommand<null>
 */
#[InternalCommand]
final readonly class EndTaskCheckCommand extends TaskCommand
{
    public function __construct(
        #[Target(Task::class)]
        public string $taskId,
        public string $waitId,
        public string $reason,
    ) {}
}
