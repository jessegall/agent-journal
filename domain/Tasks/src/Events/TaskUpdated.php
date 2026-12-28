<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\Option;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A task's title, brief, status or outcome changed.
 */
final readonly class TaskUpdated implements TaskRecordEvent
{
    /**
     * @param  string  $taskId
     * @param  Option<string>  $holderId  the actor that has the task; none for a task of nobody
     * @param  TaskStatus  $status
     */
    public function __construct(public string $taskId, public Option $holderId, public TaskStatus $status) {}
}
