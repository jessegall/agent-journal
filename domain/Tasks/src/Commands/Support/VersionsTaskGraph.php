<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\Support;

use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Models\Task;

/**
 * Works out the version of a task graph for a handler that reads the graph. The class using it takes the
 * TaskGraphVersion named version.
 *
 * @deprecated
 */
trait VersionsTaskGraph
{
    use ResolvesTaskGraph;

    /**
     * The version of the graph of the tasks with these edges, as it stands now.
     *
     * @param  array<string, Task>  $tasks
     * @param  list<TaskGraphEdge>  $edges
     */
    private function graphVersionOf(array $tasks, array $edges): string
    {
        $states = $this->graphStatesOf($tasks);

        return $this->version->ofGraph($states, $edges);
    }
}
