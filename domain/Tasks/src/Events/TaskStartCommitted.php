<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A task's start committed, so the pages that show the task read it again. It carries the task's id alone; the start
 * itself is TaskStarted, received inside its transaction.
 */
final readonly class TaskStartCommitted implements ClientUpdate, TaskEvent
{
    use DefersUntilCommit;

    public function __construct(public string $taskId) {}
}
