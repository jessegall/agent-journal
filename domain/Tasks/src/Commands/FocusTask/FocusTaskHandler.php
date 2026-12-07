<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FocusTask;

use App\Agents\Exceptions\FrameNotHeld;
use App\States\Contracts\Work\AgentFocusStore;
use App\States\Contracts\Work\CallerStackTargetReader;
use App\States\Contracts\Work\CurrentState;
use App\States\Frames\Frame;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Events\TaskFocusChanged;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\States\WorkOnTasksState;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class FocusTaskHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CallerStackTargetReader $targets,
        private AgentFocusStore $focuses,
        private CurrentState $states,
        private Dispatcher $events,

    ) {}

    /**
     * Under the task's lock: only a started task takes the caller's focus, moving it off what it focused on before,
     * and the task's work comes back on top of the caller's stack, which must hold it.
     *
     * @throws TaskChangedSinceRead
     * @throws FrameNotHeld
     */
    public function handle(FocusTaskCommand $command): void
    {
        $task = $this->task->resolve();

        $this->focuses->focus($command->actor(), $task);

        foreach ($this->targets->ofCaller() as $target) {
            $taskId = $task->id;
            $alreadyCurrent = $this->states->top($target)->filter(
                fn (Frame $frame) => $frame->state instanceof WorkOnTasksState
                    && $frame->state->stateSubject()->id === $taskId,
            );

            if ($alreadyCurrent->isDefined()) {
                continue;
            }

            $this->events->dispatch(new TaskFocusChanged($target, $taskId));
        }
    }
}
