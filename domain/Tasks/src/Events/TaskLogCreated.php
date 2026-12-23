<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\Option;

/**
 * A log line was written on a task.
 */
final readonly class TaskLogCreated implements TaskEvent
{
    /**
     * @param  string  $taskId
     * @param  Option<string>  $holderId  the actor that has the task; none for a task of nobody
     * @param  string  $logId
     * @param  string  $writerId  the actor that wrote the line
     */
    public function __construct(
        public string $taskId,
        public Option $holderId,
        public string $logId,
        public string $writerId,
    ) {}
}
