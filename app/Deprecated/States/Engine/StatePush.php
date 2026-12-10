<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\Concerns\PushesStates;
use App\Deprecated\States\MomentReplyDriver;
use App\Deprecated\States\StackRestorer;
use App\Deprecated\States\StateTypeCatalogue;

/**
 * The one way a state is pushed onto a stack, for every caller that has already authorized and locked it: finished
 * frames leave, the state goes on top unless the stack already holds it, and the stack is saved when its frames
 * changed.
 *
 * @deprecated
 */
final readonly class StatePush
{
    use PushesStates;

    public function __construct(
        private StackRestorer $restorer,
        private StateTypeCatalogue $types,
        private MomentReplyDriver $moments,
    ) {}

    /**
     * Pushes the state and answers the stack as it was saved, for a caller that checks what the push left.
     */
    public function push(StackTarget $target, AgentStackRecord $record, AgentState $state): AgentStack
    {
        return $this->pushState($target, $record, $state);
    }

    /**
     * The stack with the state on top and finished frames gone; its moments run when it is settled.
     */
    public function prepare(AgentStack $before, AgentState $state): AgentStack
    {
        return $this->prepareStatePush($before, $state);
    }

    /**
     * Saves the stack, then runs its moments once, then saves again what a state set on entering, resuming or leaving.
     */
    public function settle(StackTarget $target, AgentStackRecord $record, AgentStack $before, AgentStack $after): void
    {
        $this->settleStatePush($target, $record, $before, $after);
    }
}
