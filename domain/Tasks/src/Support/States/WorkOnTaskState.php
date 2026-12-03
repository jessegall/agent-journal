<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States;

use App\Agents\Data\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Assignments\Events\AssignmentsEnded;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Contracts\Work\WorkState;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Commands\FocusTask\FocusTaskCommand;
use Domain\Tasks\Commands\UnfocusTask\UnfocusTaskCommand;
use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskLogged;
use Domain\Tasks\Events\TaskRunClaimed;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\States\StartPayloads\TaskLogStart;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent working on one run of a task, open until the task finishes, blocks or is cancelled, a newer run is claimed,
 * or its own claim ends; a late end of an earlier claim never closes it. It holds the stop back while open, and keeps
 * the task in focus while its frame is the live top.
 */
#[StateType('tasks.work', schemaVersion: 1)]
final class WorkOnTaskState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, WaitingState, WorkState
{
    /**
     * The tool uses after which a log on the task is due.
     */
    public const int LOG_DUE_AFTER = 30;

    private bool $isWorking = true;

    private int $toolUsesSinceLog = 0;

    private bool $isHeld = true;

    /**
     * The actor holding the run's claim, once the state received it taken.
     */
    private string|null $holderId = null;

    /**
     * The claim's own assignment and those it stands on, as the last claim of this run was taken.
     *
     * @var list<string>
     */
    private array $claimAssignmentIds = [];

    private readonly string $taskId;

    private readonly int $number;

    private readonly int $runNumber;

    public function __construct(TaskWorkStart $start, private readonly StateBuilder $states)
    {
        $this->taskId = $start->task->id;
        $this->number = $start->task->number;
        $this->runNumber = $start->task->run_number;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->taskId, $this->runNumber);
    }

    public function isFinished(): bool
    {
        return ! $this->isWorking;
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->isWorking;
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Task::linkType(), $this->taskId);
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some(AgentText::of('tasks.working_on', ['task' => $this->number, 'run' => $this->runNumber]));
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof TaskEvent || $event->taskId === $this->taskId;
    }

    // ----------[ Lifecycle ]----------

    public function onEnter(): FocusTaskCommand
    {
        return new FocusTaskCommand($this->taskId);
    }

    public function onResume(): FocusTaskCommand
    {
        return new FocusTaskCommand($this->taskId);
    }

    public function onExit(): UnfocusTaskCommand
    {
        return new UnfocusTaskCommand($this->taskId);
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): Decision
    {
        $isHeldByThisAgent = $this->isHeld && ($this->holderId === null || $this->holderId === $input->hook->agentId);

        if (! $this->isWorking || ! $isHeldByThisAgent) {
            $this->isWorking = false;

            return Decision::delegate();
        }

        return Decision::deny(AgentText::of('tasks.unfinished', ['task' => $this->number]));
    }

    public function onToolFinished(ToolFinished $input): Decision|AgentState
    {
        $this->toolUsesSinceLog++;

        if ($this->toolUsesSinceLog < self::LOG_DUE_AFTER) {
            return Decision::delegate();
        }

        $this->toolUsesSinceLog = 0;

        return $this->states->make(new TaskLogStart($this->taskId, $this->number));
    }

    // ----------[ Events ]----------

    public function onTaskFinished(TaskFinished $event): void
    {
        $this->isWorking = false;
    }

    public function onTaskBlocked(TaskBlocked $event): void
    {
        $this->isWorking = false;
    }

    public function onTaskCancelled(TaskCancelled $event): void
    {
        $this->isWorking = false;
    }

    public function onTaskLogged(TaskLogged $event): void
    {
        $this->toolUsesSinceLog = 0;
    }

    public function onTaskRunClaimed(TaskRunClaimed $event): void
    {
        if ($event->runNumber !== $this->runNumber) {
            $this->isWorking = false;

            return;
        }

        $this->isHeld = true;
        $this->holderId = $event->holder->id;
        $this->claimAssignmentIds = $event->assignmentIds;
    }

    public function onAssignmentsEnded(AssignmentsEnded $event): void
    {
        if ($event->endsAnyOf($this->claimAssignmentIds)) {
            $this->isHeld = false;
        }
    }
}
