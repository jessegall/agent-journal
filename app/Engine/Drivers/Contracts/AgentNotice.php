<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * Work that waits for an agent, such as a new message in its inbox or a command it waited on that ended.
 */
interface AgentNotice
{
    /**
     * The id of the agent's actor.
     */
    public function actorId(): string;
}
