<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Tasks\Contracts\TaskWaitEvent;
use Domain\Tasks\Enums\TaskWaitChange;

/**
 * A wait between two tasks was added, removed or skipped, so both tasks' readers and their readiness read again.
 * Raised only once the change has committed.
 */
final readonly class TaskWaitChanged implements ClientUpdate, TaskEvent, TaskWaitEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $waitId,
        public string $taskId,
        public string $prerequisiteTaskId,
        public TaskWaitChange $change,
    ) {}
}
