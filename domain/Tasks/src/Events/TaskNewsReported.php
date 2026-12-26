<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use Domain\Tasks\Enums\TaskNews;

/**
 * A task was given, returned or moved for its holder, with the tasks that came along with it.
 */
final readonly class TaskNewsReported implements TaskEvent
{
    /**
     * @param  string  $taskId
     * @param  string  $holderId
     * @param  string  $causerId
     * @param  TaskNews  $news
     * @param  list<string>  $withTaskIds
     */
    public function __construct(
        public string $taskId,
        public string $holderId,
        public string $causerId,
        public TaskNews $news,
        public array $withTaskIds = [],
    ) {}

    /**
     * The ids of all tasks it is about.
     *
     * @return list<string>
     */
    public function taskIds(): array
    {
        return [$this->taskId, ...$this->withTaskIds];
    }
}
