<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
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
        $states = array_map(static fn (Task $task) => $task->status->value, $tasks);
        $edges = array_map(static fn (TaskDependency $wait) => $wait->graphEdgeAmong($tasks), $waits);

        return $this->ofGraph($states, $edges);
    }

    /**
     * The version of a graph of these task states and edges, the same whatever order they come in.
     *
     * @param  array<string, string>  $states  each task's status value by id
     * @param  list<TaskGraphEdge>  $edges
     */
    public function ofGraph(array $states, array $edges): string
    {
        $stateEntries = [];

        foreach ($states as $id => $status) {
            $stateEntries[] = [
                $id,
                $status,
            ];
        }

        $edgeEntries = array_map(static fn (TaskGraphEdge $edge) => [
            $edge->prerequisiteId,
            $edge->dependentId,
            $edge->isSatisfied,
        ], $edges);

        sort($stateEntries);
        sort($edgeEntries);

        return hash('sha256', json_encode([$stateEntries, $edgeEntries], JSON_THROW_ON_ERROR));
    }

    /**
     * The version of these tasks' graph as it is stored now.
     *
     * @param  list<string>  $ids
     */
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
}
