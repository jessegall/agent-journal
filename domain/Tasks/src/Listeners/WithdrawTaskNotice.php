<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Dto\TaskNotice;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHolderChanged;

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

        foreach ($holderId as $actorId) {
            $this->agents->withdrawNotice($actorId, TaskNotice::sourceOf($event->taskId));
        }
    }
}
