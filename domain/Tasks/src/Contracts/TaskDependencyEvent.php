<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A change to what a task waits on.
 *
 * @deprecated
 */
interface TaskDependencyEvent extends Event
{
    public string $taskId { get; }
}
