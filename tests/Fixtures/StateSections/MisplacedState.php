<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateSections;

use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\StopRequested;
use App\Agents\Dtos\AgentText;

/**
 * A state whose own answer sits among its hooks, with its hooks against the contract's order.
 */
final class MisplacedState extends AgentState implements InstructingState
{

    // ----------[ Hooks ]----------

    public function instruction(): AgentText
    {
        return AgentText::of('core.skills.read_now', ['skills' => 'none']);
    }

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        return StateReplyDecision::delegate();
    }

    public function onSessionStarted(SessionStarted $input): StateReplyDecision
    {
        return StateReplyDecision::delegate();
    }
}
