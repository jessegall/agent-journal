<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A task's title, brief, status or outcome changed.
 */
readonly class TaskUpdated implements TaskRecordEvent
{
    /**
     * @param  string  $taskId
     * @param  TaskStatus  $status
     * @param  list<string>  $projectIds  the project of the task, with the one it was moved out of
     * @param  bool  $isReopened  whether the task had ended until this change
     * @param  Option<string>  $holderId  the actor that has the task; none for a task of nobody
     */
    public function __construct(
        public string $taskId,
        public TaskStatus $status,
        public array $projectIds,
        public bool $isReopened = false,
        public Option $holderId = new None(),
    ) {}
}
