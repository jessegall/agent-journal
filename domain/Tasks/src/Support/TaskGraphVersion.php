<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskDependencyResolver;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * The version of a plan's task graph: it changes when a task's state or a wait does, so a change made against an older
 * version can be refused.
 */
final readonly class TaskGraphVersion
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskResolver $task,

        #[Resolver]
        private TaskDependencyResolver $dependency,

    ) {}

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
        return $this->of($this->task->forIds($ids)->resolve(), $this->dependency->amongTasks($ids)->resolve());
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
