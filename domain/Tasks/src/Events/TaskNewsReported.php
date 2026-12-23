<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use Domain\Tasks\Enums\TaskNews;

/**
 * A task was given, returned or moved for its holder.
 */
final readonly class TaskNewsReported implements TaskEvent
{
    public function __construct(
        public string $taskId,
        public string $holderId,
        public string $causerId,
        public TaskNews $news,
    ) {}
}
