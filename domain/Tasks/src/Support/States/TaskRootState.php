<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States;

use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\Decisions\WorkPlacement;
use App\States\Enums\PlacementMode;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Tasks\Events\StartWaitRecorded;
use Domain\Tasks\Events\TaskFocusChanged;
use Domain\Tasks\Events\TaskRunResumeRequested;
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

    /**
     * @return Generator<int, AgentState>
     */
    public function onStartWaitRecorded(StartWaitRecorded $event): Generator
    {
        if ($event->actor->isAgentOf($this->target->agentId)) {
            $wait = new TaskStartWaitStart($event->waitId, $event->taskId, $event->number, $event->unmet);

            yield $this->states->make($wait);
        }
    }

    public function onTaskWorkAccepted(TaskWorkAccepted $event): WorkPlacement
    {
        return new WorkPlacement($this->workOn($event->taskId), PlacementMode::Activate);
    }

    public function onTaskFocusChanged(TaskFocusChanged $event): WorkPlacement
    {
        return new WorkPlacement($this->workOn($event->taskId), PlacementMode::Focus);
    }

    public function onTaskRunResumeRequested(TaskRunResumeRequested $event): WorkPlacement
    {
        return new WorkPlacement($this->workOn($event->taskId), PlacementMode::Resume);
    }

    private function workOn(string $taskId): WorkOnTasksState
    {
        $start = new TaskWorkStart($this->tasks->get($taskId));

        return $this->states->makeAs(WorkOnTasksState::class, $start);
    }
}
