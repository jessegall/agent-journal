<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\Option;

/**
 * A task was deleted with its log.
 */
final readonly class TaskDeleted implements TaskEvent
{
    /**
     * @param  string  $taskId
     * @param  int  $number
     * @param  Option<string>  $holderId  the actor that had the task; none for a task of nobody
     */
    public function __construct(public string $taskId, public int $number, public Option $holderId) {}
}
