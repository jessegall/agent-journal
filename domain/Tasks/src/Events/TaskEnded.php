<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Options\Option;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A task became completed or cancelled; a change of one that had ended raises nothing.
 */
final readonly class TaskEnded implements TaskRecordEvent
{
    /**
     * @param  string  $taskId
     * @param  Option<string>  $holderId  the actor that has the task; none for a task of nobody
     * @param  TaskStatus  $status
     * @param  list<string>  $inboxIds
     * @param  EventOrigin  $origin
     */
    public function __construct(
        public string $taskId,
        public Option $holderId,
        public TaskStatus $status,
        public array $inboxIds,
        public EventOrigin $origin,
    ) {}
}
