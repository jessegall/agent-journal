<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Domain\Tasks\Events\TaskDeleted;

/**
 * Takes a deleted task out of every plan that held it, each plan in its own command, once the task's deletion has
 * committed (owner 69349).
 */
final readonly class RemoveDeletedTask
{
    public function __construct(private PlansDomain $plans, private CurrentActor $current) {}

    /**
     * Removes a deleted task from every plan that holds it.
     */
    public function handle(TaskDeleted $event): void
    {
        $actor = $this->current->actor();

        foreach ($this->plans->plansWithTask($event->taskId) as $plan) {
            $this->removeFrom($plan, $event->taskId, $actor);
        }
    }

    /**
     * Removes the task from the plan.
     */
    private function removeFrom(Plan $plan, string $taskId, Actor $actor): void
    {
        $this->plans->removeTask($actor, $plan->id, $taskId);
    }
}
