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
     * Whether the subagents started at the run of this agent run here.
     */
    public function claimsSubagentsOf(string $hostActorId): bool;

    /**
     * Starts a subagent of the acting agent here, at the run of the host, and gives its conversation with it. The host
     * is the acting agent itself, or the one whose driver it runs in.
     */
    public function startSubagent(string $hostActorId, SubagentStartOptions $options): StartedConversationData;
}
