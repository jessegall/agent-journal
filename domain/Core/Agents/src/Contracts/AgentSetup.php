<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Data\StartedConversationData;

/**
 * What the one who starts an agent gives it before its driver may take it up.
 */
interface AgentSetup
{
    /**
     * Gives the new agent of the conversation what was chosen for it.
     */
    public function applyTo(StartedConversationData $conversation): void;
}
