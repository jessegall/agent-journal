<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use Domain\Plans\Enums\PlanStatus;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStart;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides whether the journal starts a task by itself as it enters or leaves a plan.
 */
#[Scoped]
final readonly class PlanTaskStartChooser
{
    public function __construct(private TasksApi $tasks) {}

    /**
     * Has the journal start the task by itself again, once nothing holds back the plan it went into.
     */
    public function leaveToJournal(string $taskId): void
    {
        $this->tasks->chooseStart($taskId, TaskStart::ByItself);
    }

    /**
     * Leaves the start of the tasks to somebody's choice; nothing for a plan a user approved.
     *
     * @param  PlanStatus  $status  the status of the plan when it held them
     * @param  list<string>  $taskIds
     */
    public function leaveToChoice(PlanStatus $status, array $taskIds): void
    {
        if (! $status->needsApproval()) {
            return;
        }

        foreach ($taskIds as $taskId) {
            $this->tasks->chooseStart($taskId, TaskStart::ByChoice);
        }
    }
}
