<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Domains\QueryLimit;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TasksApi;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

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

        self::loadTasksOf($uncounted);

        $taskIds = $uncounted->flatMap(self::taskIdsOf(...))->values()->all();
        $tasks = $this->tasks->findManyById($taskIds)->all();

        foreach ($uncounted as $plan) {
            $plan->withTaskProgress($tasks);
        }
    }

    /**
     * Gives each plan the places of its tasks in the order of its phases, read in parts.
     *
     * @param  Collection<int, Plan>  $plans
     */
    private static function loadTasksOf(Collection $plans): void
    {
        $planIds = array_values($plans->modelKeys());

        $query = PhaseTask::queryUnder(Plan::query())
            ->havingOneOf('plan_id', $planIds)
            ->withAggregate('phase', 'position')
            ->orderBy('plan_id')
            ->orderBy('task_id')
            ->limit(QueryLimit::RECORD_LIMIT);

        $places = array_fill_keys($planIds, []);
        $part = $query->get();

        while ($part->isNotEmpty()) {
            foreach ($part as $place) {
                $places[$place->plan_id][] = $place;
            }

            if ($part->count() < QueryLimit::RECORD_LIMIT) {
                break;
            }

            $last = $part[QueryLimit::RECORD_LIMIT - 1];
            $part = $query->clone()->whereRowValues(['plan_id', 'task_id'], '>', [$last->plan_id, $last->task_id])->get();
        }

        $order = [['phase_position', 'asc'], ['position', 'asc'], ['id', 'asc']];

        foreach ($plans as $plan) {
            $ordered = new Collection($places[$plan->id])->sortBy($order);

            $plan->setRelation('phaseTasks', $ordered->values());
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
