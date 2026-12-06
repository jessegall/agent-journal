<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Actors\ActorReference;
use App\States\Contracts\Events\Event;
use Domain\Tasks\TaskEntity;

/**
 * A fact about an agent's wait to start a task.
 */
interface StartWaitEvent extends Event, TaskEntity
{
    public string $waitId { get; }

    public string $taskId { get; }

    public ActorReference $actor { get; }

    /**
     * @var list<string>
     */
    public array $unmet { get; }
}
