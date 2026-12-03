<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use Domain\Tasks\Contracts\StartWaitEvent;

/**
 * An agent's wait to start a task was read again: the prerequisites still unmet, or that the wait ended. Its version
 * only grows, so a reader keeps the newest review and drops a late one.
 */
final readonly class StartWaitReviewed implements StartWaitEvent, TaskEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<string>  $unmet  the ids of the prerequisites not yet finished or skipped
     */
    public function __construct(
        public string $waitId,
        public string $taskId,
        public ActorReference $actor,
        public int $version,
        public array $unmet,
        public bool $isEnded,
    ) {}
}
