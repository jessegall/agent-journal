<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHolderChanged;
use Domain\Tasks\Models\Task;

/**
 * Takes back what an agent was still to hear of a task that is no longer its own to do.
 */
final readonly class WithdrawTaskNotice
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Takes it back from who had the task.
     */
    public function handle(TaskDeleted|TaskEnded|TaskHolderChanged $event): void
    {
        $holderId = $event instanceof TaskHolderChanged ? $event->previousHolderId : $event->holderId;
        $record = RecordReference::to(Task::class, $event->taskId);

        foreach ($holderId as $actorId) {
            $this->agents->withdrawNotice($actorId, $record->toText());
        }
    }
}
