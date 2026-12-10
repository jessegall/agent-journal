<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\FocusTask;

use App\Agents\Exceptions\FrameNotHeld;
use App\Agents\Models\AgentStackRecord;
use App\States\Concerns\ResolvesTargetStacks;
use App\States\Contracts\Work\CallerStackTargetReader;
use App\States\Data\StackTarget;
use App\States\Frames\Frame;
use App\States\StackRestorer;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Concerns\MovesAgentFocus;
use Domain\Tasks\Events\TaskFocusChanged;
use Domain\Tasks\Exceptions\TaskChangedSinceRead;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Support\States\WorkOnTasksState;
use Generator;
use PhpOption\Option;

final readonly class FocusTaskHandler extends TaskCommandHandler
{
    use MovesAgentFocus;
    use ResolvesTargetStacks;

    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CallerStackTargetReader $targets,
        private StackRestorer $restorer,

    ) {}

    /**
     * Under the task's lock: only a started task takes the caller's focus, moving it off what it focused on before,
     * and the task's work comes back on top of the caller's stack, which must hold it.
     *
     * @throws TaskChangedSinceRead
     * @throws FrameNotHeld
     */
    public function handle(FocusTaskCommand $command): Generator
    {
        $task = $this->task->resolve();

        $this->focusAgentOn($command->actor(), $task);

        foreach ($this->targets->ofCaller() as $target) {
            $taskId = $task->id;
            $alreadyCurrent = $this->topFrameOf($target)->filter(
                fn (Frame $frame) => $frame->state instanceof WorkOnTasksState
                    && $frame->state->stateSubject()->id === $taskId,
            );

            if ($alreadyCurrent->isDefined()) {
                continue;
            }

            yield new TaskFocusChanged($target, $taskId);
        }
    }

    /**
     * The frame on top of the target's open stack; none when it has none.
     *
     * @return Option<Frame>
     */
    private function topFrameOf(StackTarget $target): Option
    {
        return $this->activeStackOf($target)->map($this->restoredTopOf(...));
    }

    private function restoredTopOf(AgentStackRecord $record): Frame
    {
        return $this->restorer->restore($record->frames, $record->target)->top();
    }
}
