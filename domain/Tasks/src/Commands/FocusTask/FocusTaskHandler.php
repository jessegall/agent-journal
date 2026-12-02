<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FocusTask;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentFocusStore;
use App\States\Contracts\Work\AgentStacks;
use App\States\Exceptions\FrameNotHeld;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;

final readonly class FocusTaskHandler extends TaskCommandHandler
{
    public function __construct(
        private AgentStacks $stacks,
        private AgentFocusStore $focuses,
        private StateBuilder $states,
    ) {}

    /**
     * Under the task's lock: only a started task takes the caller's focus, moving it off what it focused on before,
     * and the task's work comes back on top of the caller's stack, which must hold it.
     *
     * @throws TaskChangedSinceRead
     * @throws FrameNotHeld
     */
    public function handle(FocusTaskCommand $command, Task $task): void
    {
        $this->focuses->focus($command->dispatchedBy(), $task);
        $this->stacks->liftForCaller($this->states->make(new TaskWorkStart($task)));
    }
}
