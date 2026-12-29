<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TasksApi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives plans the counts of their tasks from the tasks as they are now, read for all the plans at once, so a task
 * finished or deleted while Plans was off counts as it is.
 */
#[Scoped]
final readonly class PlanProgressReader
{
    public function __construct(private TasksApi $tasks) {}

    /**
     * Gives each plan without counts its current task progress.
     *
     * @param  list<Plan>  $plans
     */
    public function count(array $plans): void
    {
        $uncounted = new Collection($plans)->reject(self::isCounted(...));

        if ($uncounted->isEmpty()) {
            return;
        }

        $uncounted->loadMissing('phaseTasks');

        $taskIds = $uncounted->flatMap(self::taskIdsOf(...))->values()->all();
        $tasks = $this->tasks->findManyById($taskIds)->all();

        foreach ($uncounted as $plan) {
            $plan->withTaskProgress($tasks);
        }
    }

    /**
     * Whether the plan has the counts of its tasks already.
     */
    private static function isCounted(Plan $plan): bool
    {
        return $plan->hasTaskProgress();
    }

    /**
     * The ids of the tasks the plan holds.
     *
     * @param  Plan  $plan
     * @return list<string>
     */
    private static function taskIdsOf(Plan $plan): array
    {
        return $plan->taskIds();
    }
}
