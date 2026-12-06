<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\States\Contracts\Events\Event;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TaskEntity;

/**
 * A task moved into another state: started, finished, blocked or cancelled.
 */
#[TransactionListenerConsent]
interface TaskStateEvent extends Event, TaskEntity
{
    public string $taskId { get; }

    public TaskStatus $previousStatus { get; }

    public string $historyEntryId { get; }

    /**
     * The state the task moved into.
     */
    public function enteredState(): TaskStatus;
}
