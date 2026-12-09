<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\Support;

use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the tasks of a graph with their waits, for a handler that compares or versions the graph as it stands.
 */
trait ResolvesTaskGraph
{
    /**
     * The tasks of the ids with their waits loaded, by id.
     *
     * @param  list<string>  $ids
     * @return array<string, Task>
     */
    private function graphTasksOf(array $ids): array
    {
        $found = TaskResolver::collection($ids)->resolve();
        $tasks = new Collection($found->all());

        return $tasks->load('waits')->keyBy('id')->all();
    }

    /**
     * The waits between the tasks as graph edges.
     *
     * @param  array<string, Task>  $tasks
     * @param  list<string>  $ids
     * @return list<TaskGraphEdge>
     */
    private function graphEdgesOf(array $tasks, array $ids): array
    {
        $edges = [];

        foreach ($tasks as $task) {
            foreach ($task->waitsWithin($ids) as $wait) {
                $edges[] = $wait->graphEdgeAmong($tasks);
            }
        }

        return $edges;
    }

    /**
     * Each task's status value by id.
     *
     * @param  array<string, Task>  $tasks
     * @return array<string, string>
     */
    private function graphStatesOf(array $tasks): array
    {
        return array_map(static fn (Task $task) => $task->asResource()->status->value, $tasks);
    }
}
