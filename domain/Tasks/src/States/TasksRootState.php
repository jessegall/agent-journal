<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Tasks\Models\Task;
use Generator;

/**
 * Holds an agent's stop once while it has a task started, asking it to log, close or block the task first; the stop
 * right after passes, so an agent is never stuck.
 */
#[State(AgentRecipient::class, 'tasks.root', isRoot: true)]
final class TasksRootState extends ActorState
{

    // ----------[ Hooks ]----------

    /**
     * Refuses the stop while the agent has a task started, unless it was refused just before.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($call->isAfterRefusedStop()) {
            return;
        }

        $started = Task::query()->ownedBy($this->actorId)->startedLowestNumberFirst()->get()->values()->all();

        if ($started !== []) {
            yield StateResponse::refuseStop(self::refusalFor($started));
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
        $numbers = array_map(static fn (Task $task): string => __('tasks.states.root.refusal_for.task', ['number' => $task->number]), $started);
        $named = implode(', ', $numbers);

        return __('tasks.states.root.refusal_for.you_still_have', ['named' => $named]);
    }
}
