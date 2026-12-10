<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Agents\Dtos\AgentText;

/**
 * A state with an instruction the agent is shown while it is the top live state that waits on the agent: a state
 * implements it because it has one.
 *
 * @deprecated
 */
interface InstructingState
{
    /**
     * The instruction the state gives the agent now.
     */
    public function instruction(): AgentText;
}
