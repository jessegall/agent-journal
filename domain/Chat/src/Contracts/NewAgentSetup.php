<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Core\Agents\Dto\AgentChoice;

/**
 * What a domain that starts a chat does with its new agent before the agent first starts.
 */
interface NewAgentSetup
{
    /**
     * Sets up the agent, which runs on the driver, model and effort.
     */
    public function setUp(string $agentActorId, AgentChoice $choice): void;
}
