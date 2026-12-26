<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartOptions;

/**
 * A place other than the journal's containers where the child agents of its own agents run, such as the user's machine.
 */
interface AgentStarter
{
    /**
     * Whether the child agents started at the run of this agent run here.
     */
    public function startsFor(string $hostActorId): bool;

    /**
     * Starts a child agent of the acting agent here, at the run of the host, and gives its conversation with it. The
     * host is the acting agent itself, or the one whose driver it runs in.
     */
    public function start(string $hostActorId, AgentStartOptions $options): StartedConversationData;
}
