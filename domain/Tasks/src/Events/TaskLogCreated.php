<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A log line was written on a task.
 */
final readonly class TaskLogCreated implements TaskLogEvent
{
    /**
     * @param  string  $taskId
     * @param  string  $logId
     * @param  string  $writerId  the actor that wrote the line
     * @param  Option<string>  $holderId  the actor that has the task; none for a task of nobody
     */
    public function __construct(
        public string $taskId,
        public string $logId,
        public string $writerId,
        public Option $holderId = new None(),
    ) {}
}
