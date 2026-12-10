<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

/**
 * Why an agent's wait to start a task ended: the task was started, it ended, the agent dropped the wait, or a newer
 * refused start of the same task took its place.
 *
 * @deprecated
 */
enum TaskStartWaitEnd: string
{
    case Started = 'started';
    case TaskEnded = 'task_ended';
    case Abandoned = 'abandoned';
    case Superseded = 'superseded';
}
