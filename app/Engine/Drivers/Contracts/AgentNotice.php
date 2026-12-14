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

    /**
     * What the notice is about, the same for the same work however often it is handed over.
     */
    public function source(): string;

    /**
     * What the agent is sent.
     */
    public function text(): string;
}
