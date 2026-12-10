<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AddTaskDependency;

use App\Actors\ActorReference;
use App\Bus\Contracts\AdvisoryLock;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Support\Resolver\Attributes\Bind;
use Domain\Tasks\Commands\Support\GuardsTaskDependencies;
use Domain\Tasks\Commands\Support\LocksTaskGraph;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class AddTaskDependencyHandler extends TaskCommandHandler
{
    use GuardsTaskDependencies;
    use LocksTaskGraph;

    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('dependentTaskId')]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AdvisoryLock $advisoryLock,
        private Gate $gate,

    ) {}

    /**
     * The new wait's id, after the graph lock and the two task locks; a self-link, an ended or started dependent, a
     * repeated wait, a wait on another project's task and a wait that would close a cycle are refused.
     *
     * @throws TaskMissing
     * @throws TaskDependencyRefused
     * @throws CrossProjectEdge
     */
    public function handle(AddTaskDependencyCommand $command): TaskDependency
    {
        $dependentTaskId = $command->dependentTaskId;
        $prerequisiteTaskId = $command->prerequisiteTaskId;

        $this->assertDistinctTasks($dependentTaskId, $prerequisiteTaskId);
        TaskResolver::one($prerequisiteTaskId)->resolve();

        [$dependent, $locked] = $this->lockTaskPair($dependentTaskId, $prerequisiteTaskId);
        $prerequisite = $this->prerequisiteFor($dependent, $locked, $prerequisiteTaskId);

        $actor = $command->actor();

        return $this->recordWait($dependent, $prerequisite, $actor);
    }

    private function assertDistinctTasks(string $dependentTaskId, string $prerequisiteTaskId): void
    {
        if ($this->namesSameTask($dependentTaskId, $prerequisiteTaskId)) {
            throw TaskDependencyRefused::onItself($this->task->resolve()->number);
        }
    }

    private function prerequisiteFor(Task $dependent, Task|null $locked, string $taskId): Task
    {
        $prerequisite = $this->assertCanAddWait($dependent, $locked, $taskId);
        $this->assertCanWait($dependent, $prerequisite);

        return $prerequisite;
    }

    private function assertCanWait(Task $dependent, Task $prerequisite): void
    {
        $prerequisite->assertSameProjectAs($dependent);

        $this->assertNoWaitCycle($dependent, $prerequisite);
    }

    private function recordWait(Task $dependent, Task $prerequisite, ActorReference $actor): TaskDependency
    {
        $wait = $dependent->createTaskDependency($prerequisite, $actor);
        $wait->createTaskDependencyHistory(TaskDependencyChange::Added, $actor, null, null);

        return $wait;
    }

    private function namesSameTask(string $dependentTaskId, string $prerequisiteTaskId): bool
    {
        return $dependentTaskId === $prerequisiteTaskId;
    }
}
