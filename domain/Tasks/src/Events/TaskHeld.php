<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use Domain\Tasks\Contracts\TaskRunEvent;

/**
 * A task is held by an actor, assigned to it as it started or resumed a run. Raised once the assignment has committed,
 * so the agent's work state knows which assignment its work stands on.
 */
final readonly class TaskHeld implements TaskEvent, TaskRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $taskId,
        public int $runNumber,
        public ActorReference $holder,
        public string $assignmentId,
    ) {}
}
