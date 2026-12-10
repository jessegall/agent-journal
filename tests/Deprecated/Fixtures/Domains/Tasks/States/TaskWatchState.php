<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Tasks\States;

use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Work\DurableState;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\StopRequested;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskFinished;
use Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskCancelled\RecordTaskCancelledCommand;
use Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskFinished\RecordTaskFinishedCommand;
use Tests\Deprecated\Support\TestText;

/**
 * A fixture watcher whose context identifies the frame reacting to a Tasks fact.
 */
#[StateType('tasks.task_watch', schemaVersion: 1)]
class TaskWatchState extends AgentState implements DurableState, SubjectState
{
    public function __construct(private readonly string $taskId, private readonly int $runNumber) {}

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->taskId, $this->runNumber);
    }

    public function onStopRequested(StopRequested $input): ContextLine
    {
        return new ContextLine(TestText::of("Watch {$this->runNumber} is active."));
    }

    public function onTaskFinished(TaskFinished $event): RecordTaskFinishedCommand|StateReplyDecision
    {
        if ($event->taskId !== $this->taskId) {
            return StateReplyDecision::delegate();
        }

        return new RecordTaskFinishedCommand($event->taskId, $this->runNumber);
    }

    public function onTaskCancelled(TaskCancelled $event): RecordTaskCancelledCommand|StateReplyDecision
    {
        if ($event->taskId !== $this->taskId) {
            return StateReplyDecision::delegate();
        }

        return new RecordTaskCancelledCommand($event->taskId, $this->runNumber);
    }

}
