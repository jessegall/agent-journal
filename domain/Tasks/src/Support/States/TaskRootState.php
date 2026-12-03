<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States;

use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Tasks\Events\StartWaitRecorded;
use Domain\Tasks\Events\TaskFocusChanged;
use Domain\Tasks\Events\TaskWorkAccepted;
use Domain\Tasks\Repositories\Support\TaskFinder;
use Domain\Tasks\Support\States\StartPayloads\TaskStartWaitStart;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Generator;

#[StateType('tasks.root', schemaVersion: 1)]
final class TaskRootState extends SessionRootState
{
    public function __construct(
        SessionStart $start,
        private readonly StateBuilder $states,
        private readonly TaskFinder $tasks,
    ) {
        parent::__construct($start);
    }

    /** @return Generator<int, AgentState> */
    public function onStartWaitRecorded(StartWaitRecorded $event): Generator
    {
        if ($event->actor->isAgentOf($this->target->agentId)) {
            $wait = new TaskStartWaitStart($event->waitId, $event->taskId, $event->number, $event->unmet);
            yield $this->states->make($wait);
        }
    }

    public function onTaskWorkAccepted(TaskWorkAccepted $event): AgentState
    {
        return $this->states->make(new TaskWorkStart($this->tasks->get($event->taskId)));
    }

    public function onTaskFocusChanged(TaskFocusChanged $event): AgentState
    {
        return $this->states->make(new TaskWorkStart($this->tasks->get($event->taskId)));
    }
}
