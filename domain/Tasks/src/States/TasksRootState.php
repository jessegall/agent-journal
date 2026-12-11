<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\StateAnswer;
use Domain\Actors\Models\Actor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksStore;

/**
 * Holds an agent's stop once while it has a task started, asking it to log, close or block the task first; the stop
 * right after passes, so an agent is never stuck.
 */
#[RootState(Actor::class)]
#[StateType('tasks.root')]
final class TasksRootState extends ActorState
{
    public function __construct(private readonly TasksStore $tasks) {}

    // ----------[ Hooks ]----------

    /**
     * Refuses the stop while the agent has a task started, unless it was refused just before.
     *
     * @return iterable<StateAnswer>
     */
    public function onStopRequested(HookCall $call): iterable
    {
        if ($call->isAfterRefusedStop()) {
            return;
        }

        $started = $this->tasks->startedTasksOf($this->actorId);

        if ($started !== []) {
            yield StateAnswer::deny(self::refusalFor($started));
        }
    }

    // ----------[ Internals ]----------
    /**
     * What the agent reads when its stop is refused: the tasks still started, and what to do with each.
     *
     * @param  non-empty-list<Task>  $started
     * @return string
     */
    private static function refusalFor(array $started): string
    {
        $numbers = array_map(static fn (Task $task): string => "task {$task->number}", $started);
        $named = implode(', ', $numbers);

        return "You still have {$named} started: log where it stands and close it, or block it with the reason, "
            .'before you stop.';
    }
}
