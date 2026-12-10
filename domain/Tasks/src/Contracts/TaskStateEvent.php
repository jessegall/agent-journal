<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\States\Contracts\Events\Event;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A task moved into another state: started, finished, blocked or cancelled.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
interface TaskStateEvent extends Event
{
    public string $taskId { get; }

    public TaskStatus $previousStatus { get; }

    public string $historyEntryId { get; }

    /**
     * The state the task moved into.
     */
    public function enteredState(): TaskStatus;
}
