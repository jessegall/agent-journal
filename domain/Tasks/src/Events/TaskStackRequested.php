<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Agents\Contracts\Events\PushesWork;
use App\States\Data\StackTarget;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Models\Task;

/**
 * @deprecated
 */
abstract readonly class TaskStackRequested implements PushesWork, TaskEvent
{
    /**
     * The stack asked to take the task.
     */
    public function __construct(public StackTarget $target, public string $taskId) {}

    public function requiredSubject(): RecordIdentity
    {
        return new RecordIdentity(Task::linkType(), $this->taskId);
    }
}
