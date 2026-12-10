<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\Support;

use App\Support\IdList;
use Domain\Tasks\Dtos\TaskDependencyLink;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Reads what a task waits on, with the tasks it waits for, for a handler that refuses or reviews unmet waits.
 *
 * @deprecated
 */
trait ResolvesTaskWaits
{
    /**
     * The task's waits that their prerequisite has not met, each as a link to that prerequisite.
     *
     * @return list<TaskDependencyLink>
     */
    private function unmetWaitsOf(Task $task): array
    {
        $waits = $task->waits;
        $prerequisiteIds = array_values(array_map(strval(...), $waits->pluck('prerequisite_task_id')->all()));
        $prerequisites = TaskResolver::collection($prerequisiteIds)->resolve()->keyBy('id')->all();
        $unmet = [];

        foreach ($waits as $wait) {
            $prerequisite = $prerequisites[$wait->prerequisite_task_id] ?? null;
            $link = $wait->linkTo($prerequisite, $wait->prerequisite_task_id, $prerequisite);

            $isSatisfied = $link->isSatisfied;

            if (! $isSatisfied) {
                $unmet[] = $link;
            }
        }

        return $unmet;
    }

    /**
     * The ids of the tasks the task still waits for.
     *
     * @return list<string>
     */
    private function unmetPrerequisiteIdsOf(Task $task): array
    {
        return array_map(static fn (TaskDependencyLink $link) => $link->taskId, $this->unmetWaitsOf($task));
    }

    /**
     * Every wait of the tasks, read with the tasks in one go.
     *
     * @param  string|list<string>  ...$ids
     * @return Collection<int, TaskDependency>
     */
    private function waitsOfTasks(array|string ...$ids): Collection
    {
        $flatIds = IdList::flatten($ids);

        $resolved = TaskResolver::collection($flatIds)->resolve();
        $tasks = EloquentCollection::make($resolved->all());
        $tasks->load('waits');

        return $tasks->flatMap(static fn (Task $task) => $task->waits)->toBase();
    }
}
