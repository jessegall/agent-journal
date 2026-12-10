<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Records\Contracts\RecordChanged;
use Domain\Tasks\Concerns\ChangesTaskList;
use Domain\Tasks\Contracts\TaskDependencyEvent;
use Domain\Tasks\Contracts\TaskRunEndEvent;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * A task is blocked. Raised only once the change has committed; it names the state the task left, so a
 * tally of task states moves by one, and the id of its entry in the task's history, so a reader takes it once. Plans keeps its phase tallies in the same transaction.
 *
 * @deprecated
 */
final readonly class TaskBlocked implements
    ClientUpdate,
    ListSubjectFact,
    RecordChanged,
    TaskDependencyEvent,
    TaskEvent,
    TaskRunEndEvent
{
    use ChangesTaskList;

    public function __construct(
        public string $taskId,
        public TaskStatus $previousStatus,
        public string $historyEntryId,
    ) {}

    public function recordType(): string
    {
        return Task::linkType();
    }

    public function recordId(): string
    {
        return $this->taskId;
    }

    public function enteredState(): TaskStatus
    {
        return TaskStatus::Blocked;
    }
}
