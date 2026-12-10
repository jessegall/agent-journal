<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Tasks\Concerns\ChangesTaskList;

/**
 * A task's start committed, so the pages that show the task read it again. It carries the task's id alone; the start
 * itself is TaskStarted, received inside its transaction.
 *
 * @deprecated
 */
final readonly class TaskStartCommitted implements ClientUpdate, ListSubjectFact, TaskEvent
{
    use ChangesTaskList;

    public function __construct(public string $taskId) {}
}
