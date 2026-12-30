<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A line a state yields for its own agent to read later, which only the walk of a stack takes.
 */
interface AgentLine
{
    /**
     * The message that has the keeper keep the line for the agent.
     */
    public function commandFor(string $actorId, AgentLineKeeper $keeper): BusMessage;
}
