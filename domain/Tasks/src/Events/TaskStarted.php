<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;
use App\Scripts\Contracts\ScriptAvailable;
use Domain\Tasks\Contracts\TaskStateEvent;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A task run started for an agent and session, raised by the task inside the transaction that started it. Plans
 * reads the started task's plan and moves its phase tallies from the state the task left in that transaction; its
 * listeners are named as text so Tasks does not depend on Plans. It names the id of its entry in the task's history.
 */
#[TransactionListenerConsent]
final readonly class TaskStarted implements ScriptAvailable, TaskEvent, TaskStateEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $taskId,
        public ActorReference $actor,
        public TaskStatus $previousStatus,
        public string $historyEntryId,
    ) {}

    public function enteredState(): TaskStatus
    {
        return TaskStatus::Started;
    }
}
