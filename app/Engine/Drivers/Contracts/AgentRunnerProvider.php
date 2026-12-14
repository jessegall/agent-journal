<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * A domain that runs agents in a place of its own.
 */
interface AgentRunnerProvider
{
    /**
     * The domain's places to run agents.
     *
     * @return list<class-string<AgentRunner>>
     */
    public function agentRunners(): array;
}
