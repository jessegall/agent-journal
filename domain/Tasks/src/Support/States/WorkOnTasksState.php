<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States;

use App\Agents\Data\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Assignments\Events\AssignmentsEnded;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\UniqueState;
use App\States\Contracts\Work\WaitingState;
use App\States\Contracts\Work\WorkState;
use App\States\Decisions\StateReplyDecision;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Commands\ClearTaskFocus\ClearTaskFocusCommand;
use Domain\Tasks\Commands\FocusTask\FocusTaskCommand;
use Domain\Tasks\Data\TaskInHand;
use Domain\Tasks\Data\TasksInHand;
use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskFocusChanged;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Events\TaskLogged;
use Domain\Tasks\Events\TaskRunResumeRequested;
use Domain\Tasks\Events\TaskWorkAccepted;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Repositories\Support\TaskFinder;
use Domain\Tasks\Support\States\StartPayloads\TaskLogStart;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Generator;

/**
 * An agent's work on the tasks it holds in hand, one state for all of them: the task taken last, or focused last, is
 * the one it works on, and closing that one moves the focus to the one before it.
 */
#[StateType('tasks.work', schemaVersion: 1)]
final class WorkOnTasksState extends AgentState implements DurableState, FinishingState, InstructingState, UniqueState, WaitingState, WorkState
{
    private bool $hasEnded = false;

    private TasksInHand $tasks;

    public function __construct(
        TaskWorkStart $start,
        private readonly StateBuilder $states,
        private readonly TaskFinder $finder,
    ) {
        $this->tasks = TasksInHand::of(TaskInHand::of($start->task));
    }

    /**
     * The run of the task in focus.
     */
    public function focusedRun(): SubjectReference
    {
        return $this->tasks->focused()->subject();
    }

    public function isFinished(): bool
    {
        return $this->hasEnded;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->hasEnded;
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Task::linkType(), $this->tasks->focused()->taskId);
    }

    public function instruction(): AgentText
    {
        $focused = $this->tasks->focused();

        return AgentText::of('tasks.working_on', ['task' => $focused->number, 'run' => $focused->runNumber]);
    }

    // ----------[ Lifecycle ]----------

    public function onEnter(): FocusTaskCommand
    {
        return $this->focusCommand();
    }

    public function onResume(): FocusTaskCommand
    {
        return $this->focusCommand();
    }

    public function onExit(): ClearTaskFocusCommand
    {
        return new ClearTaskFocusCommand($this->tasks->focused()->taskId);
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        $agentId = $input->hook->agentId;

        if (! $this->tasks->isAnyHeldBy($agentId)) {
            $this->hasEnded = true;

            return StateReplyDecision::delegate();
        }

        $this->tasks = $this->tasks->heldBy($agentId);

        return StateReplyDecision::deny(AgentText::of('tasks.unfinished', ['task' => $this->tasks->focused()->number]));
    }

    public function onToolFinished(ToolFinished $input): StateReplyDecision|AgentState
    {
        $focused = $this->tasks->focused();
        $focused->countToolUse();

        if (! $focused->isLogDue()) {
            return StateReplyDecision::delegate();
        }

        $focused->restartLogCount();

        return $this->states->make(new TaskLogStart($focused->taskId, $focused->number));
    }

    // ----------[ Events ]----------

    public function onTaskWorkAccepted(TaskWorkAccepted $event): FocusTaskCommand
    {
        return $this->takeIn($event->taskId);
    }

    public function onTaskRunResumeRequested(TaskRunResumeRequested $event): FocusTaskCommand
    {
        return $this->takeIn($event->taskId);
    }

    public function onTaskFocusChanged(TaskFocusChanged $event): void
    {
        $this->tasks = $this->tasks->focusedOn($event->taskId);
    }

    /**
     * @return Generator<int, FocusTaskCommand>
     */
    public function onTaskFinished(TaskFinished $event): Generator
    {
        if ($this->passesFocusOn($event->taskId)) {
            yield $this->focusCommand();
        }
    }

    /**
     * @return Generator<int, FocusTaskCommand>
     */
    public function onTaskBlocked(TaskBlocked $event): Generator
    {
        if ($this->passesFocusOn($event->taskId)) {
            yield $this->focusCommand();
        }
    }

    /**
     * @return Generator<int, FocusTaskCommand>
     */
    public function onTaskCancelled(TaskCancelled $event): Generator
    {
        if ($this->passesFocusOn($event->taskId)) {
            yield $this->focusCommand();
        }
    }

    public function onTaskLogged(TaskLogged $event): void
    {
        foreach ($this->tasks->itemOf($event->taskId) as $task) {
            $task->restartLogCount();
        }
    }

    public function onTaskHeld(TaskHeld $event): void
    {
        foreach ($this->tasks->itemOf($event->taskId) as $task) {
            $task->holdUnder($event);
        }
    }

    public function onAssignmentsEnded(AssignmentsEnded $event): void
    {
        foreach ($this->tasks->items as $task) {
            $task->releaseWhenEnded($event->assignmentIds);
        }
    }

    // ----------[ Internals ]----------

    private function takeIn(string $taskId): FocusTaskCommand
    {
        $this->tasks = $this->tasks->takenIn(TaskInHand::of($this->finder->get($taskId)));

        return new FocusTaskCommand($taskId);
    }

    /**
     * Lets the task go and answers whether the focus passes on to the task before it; when it was the last task, the
     * state ends and its exit takes the focus off it. A task it does not hold changes nothing.
     */
    private function passesFocusOn(string $taskId): bool
    {
        if (! $this->tasks->holds($taskId)) {
            return false;
        }

        if ($this->tasks->holdsOnly($taskId)) {
            $this->hasEnded = true;

            return false;
        }

        $wasFocused = $this->tasks->isFocusedOn($taskId);
        $this->tasks = $this->tasks->without($taskId);

        return $wasFocused;
    }

    private function focusCommand(): FocusTaskCommand
    {
        return new FocusTaskCommand($this->tasks->focused()->taskId);
    }
}
