<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Tasks\Models\Task;

/**
 * Something happened to a task or its log.
 */
#[PlacedIn(Task::class, 'taskId')]
#[PlacedIn(property: 'holderId', type: 'actor')]
#[PlacedIn(property: 'previousHolderId', type: 'actor')]
#[PlacedIn(property: 'writerId', type: 'actor')]
interface TaskEvent extends BusMessage
{
    /**
     * The id of the task the event is about.
     */
    public string $taskId { get; }
}
