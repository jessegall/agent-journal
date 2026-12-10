<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use App\Support\IdList;
use Domain\Tasks\Commands\Support\GuardsTaskDependencies;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskGraph;
use Domain\Tasks\Data\TaskGraphNode;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\TaskGraphVersion;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;

/**
 * Builds the graph of a plan's tasks from the waits the task readers already use: the direct waits of those tasks,
 * kept when both ends are in the plan, and each task's own permission to change its waits.
 */
final readonly class TaskGraphSource
{
    use GuardsTaskDependencies;

    public function __construct(
        private TaskVisibility $visibility,
        private Gate $gate,
        private TaskGraphVersion $version,
    ) {}

    /**
     * The graph of the plan's tasks, with the chosen task.
     *
     * @param  string|list<string>  ...$ids  the tasks of the plan
     */
    public function graphOf(string $planId, string $selectedId, array|string ...$ids): TaskGraph
    {
        $flatIds = IdList::flatten($ids);

        $this->visibility->requireAllVisible($flatIds);

        $found = TaskResolver::collection($flatIds)->resolve();
        $tasks = $found->keyBy('id')->all();

        $waits = TaskGraphVersion::waitsBetween($tasks, $flatIds);
        $edges = array_map(static fn (TaskDependency $wait) => $wait->graphEdgeAmong($tasks), $waits);
        $nodes = $this->nodesOf($found);

        return TaskGraph::from(
            [
                'planId' => $planId,
                'version' => $this->version->of($tasks, $waits),
                'nodes' => $nodes,
                'edges' => $edges,
                'selectedId' => $selectedId,
            ],
        );
    }

    /**
     * @param  Collection<int, Task>  $found
     * @return list<TaskGraphNode>
     */
    private function nodesOf(Collection $found): array
    {
        return [...$found->map(fn (Task $task) => $this->nodeOf($task))];
    }

    private function nodeOf(Task $task): TaskGraphNode
    {
        $taskResource = $task->asResource();

        $canEdit = $this->canChangeWaits($task);

        return TaskGraphNode::from(
            [
                'id' => $taskResource->id,
                'number' => $taskResource->number,
                'title' => $taskResource->title,
                'status' => $taskResource->status,
                'address' => "/tasks/{$taskResource->number}",
                'canEditWaits' => $canEdit,
                'reason' => $this->reason($canEdit, $task),
            ],
        );
    }

    private function reasonFor(Task $task): string
    {
        if ($task->status->hasEnded()) {
            return "Task {$task->number} has ended, so its waits no longer change.";
        }

        return 'You may not change the waits of this task.';
    }

    private function reason(bool $canEdit, Task $task): Optional|string
    {
        if ($canEdit) {
            return Optional::create();
        }

        return $this->reasonFor($task);
    }
}
