<?php

declare(strict_types=1);

namespace Domain\Tasks\Queries;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Contracts\TaskGraphQuery as TaskGraphResolverContract;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Data\TaskGraph;
use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Data\TaskGraphNode;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskDependencyResolver;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\TaskDependencyGuard;
use Domain\Tasks\Support\TaskGraphVersion;
use Spatie\LaravelData\Optional;

/**
 * Builds the graph of a plan's tasks from the waits the task readers already use: the direct waits of those tasks,
 * kept when both ends are in the plan, and each task's own permission to change its waits.
 */
final readonly class TaskGraphQuery implements TaskGraphResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskResolver $task,

        #[Resolver]
        private TaskDependencyResolver $dependency,

        // ----------[ Dependencies ]----------

        private TaskVisibility $visibility,
        private TaskDependencyGuard $rules,
        private TaskGraphVersion $version,

    ) {}

    public function graphOf(string $planId, array $ids, string $selectedId, string $returnAddress): TaskGraph
    {
        $this->visibility->requireAllVisible($ids);

        $tasks = $this->task->forIds($ids)->resolve();

        $waits = $this->dependency->amongTasks($ids)->resolve();

        $edges = array_map(fn (TaskDependency $wait) => self::edgeOf($wait, $tasks), $waits);

        $taskNodes = array_map(fn (Task $task) => $this->nodeOf($task), $tasks);
        $nodes = array_values($taskNodes);

        return TaskGraph::from(
            [
                'planId' => $planId,
                'version' => $this->version->of($tasks, $waits),
                'nodes' => $nodes,
                'edges' => $edges,
                'returnAddress' => $returnAddress,
                'selectedId' => $selectedId,
            ],
        );
    }

    private function nodeOf(Task $task): TaskGraphNode
    {
        $taskResource = $task->asResource();

        $canEdit = $this->rules->canChange($task);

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

    /**
     * @param  array<string, Task>  $tasks
     */
    private static function edgeOf(TaskDependency $wait, array $tasks): TaskGraphEdge
    {
        $isSatisfied = $wait->isSatisfiedBy($tasks[$wait->prerequisite_task_id]->state ?? null);

        return new TaskGraphEdge($wait->prerequisite_task_id, $wait->dependent_task_id, $isSatisfied);
    }

    private function reason(bool $canEdit, Task $task): Optional|string
    {
        if ($canEdit) {
            return Optional::create();
        }

        return $this->reasonFor($task);
    }
}
