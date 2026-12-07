<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AddTaskWait;

use App\Actors\ActorReference;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Support\Resolver\Attributes\Bind;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskVisibility;
use Domain\Tasks\Enums\TaskWaitChange;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Exceptions\TaskWaitRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Models\TaskWaitHistory;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\TaskGraphLock;
use Domain\Tasks\Support\TaskWaitGuard;

final readonly class AddTaskWaitHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('dependentTaskId')]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private TaskVisibility $tasks,
        private TaskGraphLock $lock,
        private TaskWaitGuard $rules,

    ) {}

    /**
     * The new wait's id, after the graph lock and the two task locks; a self-link, an ended or started dependent, a
     * repeated wait, a wait on another project's task and a wait that would close a cycle are refused.
     *
     * @throws TaskMissing
     * @throws TaskWaitRefused
     * @throws CrossProjectEdge
     */
    public function handle(AddTaskWaitCommand $command): string
    {
        if ($command->dependentTaskId === $command->prerequisiteTaskId) {
            throw TaskWaitRefused::onItself($this->task->resolve()->number);
        }

        $this->tasks->requireVisible($command->prerequisiteTaskId);
        [$dependent, $locked] = $this->lock->lock($command->dependentTaskId, $command->prerequisiteTaskId);
        $prerequisite = $this->rules->assertCanAdd($dependent, $locked, $command->prerequisiteTaskId);
        $this->assertCanWait($dependent, $prerequisite);
        $actor = $command->actor();

        return $this->recordWait($dependent, $prerequisite, $actor);
    }

    private function assertCanWait(Task $dependent, Task $prerequisite): void
    {
        $prerequisite->assertSameProjectAs($dependent);

        $this->rules->assertNoCycle($dependent, $prerequisite);
    }

    private function recordWait(Task $dependent, Task $prerequisite, ActorReference $actor): string
    {
        $wait = TaskWait::create($dependent, $prerequisite, $actor);
        TaskWaitHistory::create($wait, TaskWaitChange::Added, $actor, null, null);

        return $wait->getKey();
    }
}
