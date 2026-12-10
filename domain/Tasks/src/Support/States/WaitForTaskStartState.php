<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States;

use App\Agents\Dtos\AgentText;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Commands\RefreshTaskDependency\RefreshTaskDependencyCommand;
use Domain\Tasks\Events\StartWaitReviewed;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskDependencyChanged;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\States\StartPayloads\TaskStartWaitStart;

/**
 * An agent's refused start of a task, waiting on the task's prerequisites. Each change to the task or a prerequisite
 * asks for a fresh review; only a newer review of this wait counts. When nothing is unmet it notifies the agent the task
 * can start, and never starts it itself; it ends once the task is started or ends, or the wait is dropped.
 *
 * @deprecated
 */
#[StateType('tasks.wait_for_start', schemaVersion: 1)]
final class WaitForTaskStartState extends AgentState implements FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    private bool $isEnded = false;

    private int $version = 0;

    /**
     * @var list<string>
     */
    private array $unmet;

    private readonly string $waitId;

    private readonly string $taskId;

    private readonly int $number;

    public function __construct(TaskStartWaitStart $start)
    {
        $this->waitId = $start->waitId;
        $this->taskId = $start->taskId;
        $this->number = $start->number;
        $this->unmet = $start->unmet;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->waitId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Task::linkType(), $this->taskId);
    }

    public function isFinished(): bool
    {
        return $this->isEnded;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->isEnded && $this->unmet === [];
    }

    public function instruction(): AgentText
    {
        return AgentText::of('tasks.start_ready', ['task' => $this->number]);
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof TaskEvent
            || $event->taskId === $this->taskId
            || in_array($event->taskId, $this->unmet, true);
    }

    // ----------[ Lifecycle ]----------

    public function onEnter(): RefreshTaskDependencyCommand
    {
        return $this->refresh();
    }

    // ----------[ Events ]----------

    public function onTaskDependencyChanged(TaskDependencyChanged $event): RefreshTaskDependencyCommand
    {
        return $this->refresh();
    }

    public function onTaskFinished(TaskFinished $event): RefreshTaskDependencyCommand
    {
        return $this->refresh();
    }

    public function onTaskCancelled(TaskCancelled $event): RefreshTaskDependencyCommand
    {
        return $this->refresh();
    }

    public function onTaskHeld(TaskHeld $event): RefreshTaskDependencyCommand
    {
        return $this->refresh();
    }

    public function onStartWaitReviewed(StartWaitReviewed $event): void
    {
        if (! $this->isNewReview($event->waitId, $event->version)) {
            return;
        }

        $this->version = $event->version;
        $this->unmet = $event->unmet;
        $this->isEnded = $event->isEnded;
    }

    // ----------[ Internals ]----------

    private function isNewReview(string $waitId, int $version): bool
    {
        return $waitId === $this->waitId && $version > $this->version;
    }

    private function refresh(): RefreshTaskDependencyCommand
    {
        return new RefreshTaskDependencyCommand($this->taskId, $this->waitId);
    }
}
