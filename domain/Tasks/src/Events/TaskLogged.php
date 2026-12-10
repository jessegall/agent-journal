<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Tasks\Concerns\ChangesTaskList;

/**
 * A line was added to a task run's log. Raised only once the change has committed; it names the entry so a reader
 * takes it once.
 *
 * @deprecated
 */
final readonly class TaskLogged implements ClientUpdate, ListSubjectFact, TaskEvent
{
    use ChangesTaskList;

    public function __construct(
        public string $taskId,
        public string $entryId,
    ) {}
}
