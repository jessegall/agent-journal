<?php

declare(strict_types=1);

namespace App\States\Contracts\Work;

use App\Agents\Data\AgentText;

/**
 * A state with an instruction the agent is shown while it is the top live state that waits on the agent: a state
 * implements it because it has one.
 */
interface InstructingState
{
    /**
     * The instruction the state gives the agent now.
     */
    public function instruction(): AgentText;
}
