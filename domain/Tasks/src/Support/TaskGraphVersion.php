<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * The version of a plan's task graph: it changes when a task's state or a wait does, so a change made against an older
 * version can be refused.
 */
final readonly class TaskGraphVersion
{
    /**
     * @param  array<string, Task>  $tasks  the plan's tasks by id, in the graph's order
     * @param  list<TaskDependency>  $waits  the waits between them
     */
    public function of(array $tasks, array $waits): string
    {
        $states = self::statesOf($tasks);

        $edges = array_map(
            fn (TaskDependency $wait) => [
                $wait->prerequisite_task_id,
                $wait->dependent_task_id,
                $wait->isSatisfiedBy($tasks[$wait->prerequisite_task_id]->state ?? null),
            ],
            $waits,
        );

        // Rows come back in no fixed order, so the same graph must hash the same whatever order it was read in.
        sort($states);
        sort($edges);

        return hash('sha256', json_encode([$states, $edges], JSON_THROW_ON_ERROR));
    }

    /**
     * The version of these tasks' graph as it is stored now.
     *
     * @param  list<string>  $ids
     */
    public function current(array $ids): string
    {
        $found = TaskResolver::collection(...$ids)->resolve();
        $tasks = $found->keyBy('id')->all();
        $waits = self::waitsBetween($tasks, $ids);

        return $this->of($tasks, $waits);
    }

    /**
     * The waits whose two tasks are both among these.
     *
     * @param  array<string, Task>  $tasks
     * @param  list<string>  $ids
     * @return list<TaskDependency>
     */
    public static function waitsBetween(array $tasks, array $ids): array
    {
        $listed = array_values($tasks);
        $loaded = new Collection($listed);
        $loaded->load('waits');

        $waits = $loaded->flatMap(static fn (Task $task) => $task->waitsWithin($ids));

        return array_values($waits->all());
    }

    /**
     * Each task's id and status, in the graph's order.
     *
     * @param  array<string, Task>  $tasks
     * @return list<array{string, string}>
     */
    private static function statesOf(array $tasks): array
    {
        $states = array_map(fn (Task $task) => [
            $task->id,
            $task->status->value,
        ], $tasks);

        return array_values($states);
    }
}
