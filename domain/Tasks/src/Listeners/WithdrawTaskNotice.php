<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHolderChanged;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Models\Task;

/**
 * Takes back a notice that still waits for an agent about a task that is no longer its own to do, or that it works on
 * already.
 */
final readonly class WithdrawTaskNotice
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Takes it back from who had the task.
     */
    public function handle(TaskDeleted|TaskEnded|TaskHolderChanged|TaskUpdated $event): void
    {
        if ($event instanceof TaskUpdated && ! $event->status->is(TaskStatus::Started)) {
            return;
        }

        $holderId = $event instanceof TaskHolderChanged ? $event->previousHolderId : $event->holderId;
        $record = RecordReference::to(Task::class, $event->taskId);

        foreach ($holderId as $actorId) {
            $this->agents->withdrawNotice($actorId, $record->toText());
        }
    }
}
