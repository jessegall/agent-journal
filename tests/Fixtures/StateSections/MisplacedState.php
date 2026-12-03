<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateSections;

use App\States\Contracts\Work\InstructingState;
use App\States\AgentState;
use App\States\Decisions\Decision;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\StopRequested;
use App\Agents\Data\AgentText;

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

    public function onStopRequested(StopRequested $input): Decision
    {
        return Decision::delegate();
    }

    public function onSessionStarted(SessionStarted $input): Decision
    {
        return Decision::delegate();
    }
}
