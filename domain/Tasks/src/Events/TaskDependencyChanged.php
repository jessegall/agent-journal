<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Tasks\Concerns\ChangesTaskList;
use Domain\Tasks\Contracts\TaskDependencyEvent;
use Domain\Tasks\Enums\TaskDependencyChange;

/**
 * A wait between two tasks was added, removed or skipped, so both tasks' readers and their readiness read again.
 * Raised only once the change has committed.
 *
 * @deprecated
 */
final readonly class TaskDependencyChanged implements ClientUpdate, ListSubjectFact, TaskDependencyEvent, TaskEvent
{
    use ChangesTaskList;

    public function __construct(
        public string $waitId,
        public string $taskId,
        public string $prerequisiteTaskId,
        public TaskDependencyChange $change,
    ) {}
}
