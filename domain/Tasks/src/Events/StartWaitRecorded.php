<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use Domain\Tasks\Contracts\StartWaitEvent;

/**
 * An agent's start of a task was refused on its unfinished prerequisites, and the wait to start it was kept once the
 * refused start had rolled back.
 */
final readonly class StartWaitRecorded implements StartWaitEvent, TaskEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<string>  $unmet  the ids of the prerequisites not yet finished or skipped
     */
    public function __construct(
        public string $waitId,
        public string $taskId,
        public int $number,
        public ActorReference $actor,
        public array $unmet,
    ) {}
}
