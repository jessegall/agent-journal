<?php

declare(strict_types=1);

namespace App\States\Contracts\Work;

use App\Agents\Data\AgentText;
use PhpOption\Option;

/**
 * A state with an instruction the agent is shown while it is the top live state that waits on the agent.
 */
interface InstructingState
{
    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option;
}
