<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\Option;

/**
 * A task became completed or cancelled; a change of one that had ended raises nothing.
 */
final readonly class TaskEnded implements TaskEvent
{
    /**
     * @param  string  $taskId
     * @param  Option<string>  $holderId  the actor that has the task; none for a task of nobody
     */
    public function __construct(public string $taskId, public Option $holderId) {}
}
