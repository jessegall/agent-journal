<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\SubagentStartOptions;

/**
 * A place other than the journal's containers where the subagents of its own agents run, such as the user's machine.
 */
interface SubagentRunner
{
    /**
     * Whether the subagents this agent starts run here.
     */
    public function claimsSubagentsOf(string $parentActorId): bool;

    /**
     * Starts a subagent of the agent here, and gives its conversation with it.
     */
    public function startSubagent(string $parentActorId, SubagentStartOptions $options): StartedConversationData;
}
