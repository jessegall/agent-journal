<?php

declare(strict_types=1);

namespace App\Http\Contracts;

/**
 * Where the viewer's conversation with an agent opens: the page a domain shows it on, or none while no domain offers
 * conversations.
 */
interface AgentConversationAddress
{
    /**
     * The address of the viewer's conversation with the agent; none while there is none to open.
     */
    public function address(string $agentId): string|null;
}
