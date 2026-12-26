<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TaskFilters;

/**
 * Finds the one plan an agent works on now.
 */
final readonly class WorkedPlanReader
{
    public function __construct(private TasksApi $tasks) {}

    /**
     * The started plan with a task that was started, or else the one changed last; none for an agent without one.
     *
     * @param  Actor  $actor
     * @return Option<Plan>
     */
    public function planOf(Actor $actor): Option
    {
        $started = Plan::query()->forActor($actor)->withStatuses(PlanStatus::Started)->latest('updated_at')->get();

        return Option::fromValue($started->first($this->hasStartedTask(...)) ?? $started->first());
    }

    /**
     * Whether a task of the plan is worked on now.
     */
    private function hasStartedTask(Plan $plan): bool
    {
        return $this->tasks->findMany(TaskFilters::all()->only($plan->taskIds())->notEnded())
            ->contains(static fn (TaskContract $task): bool => $task->status->is(TaskStatus::Started));
    }
}
