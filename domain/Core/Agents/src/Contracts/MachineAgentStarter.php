<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\MachineAgentStart;

/**
 * Starts agents on the connected machines available to the actor.
 */
interface MachineAgentStarter
{
    /**
     * Starts the conversation and queues its run on the named machine.
     */
    public function startOnMachine(Actor $actor, MachineAgentStart $start): StartedConversationData;
}
