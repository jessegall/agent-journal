<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Contracts\AgentConversationAddress;

/**
 * An agent's conversation address while no domain offers conversations: there is none to open.
 */
final readonly class NoAgentConversationAddress implements AgentConversationAddress
{
    public function address(string $agentId): string|null
    {
        return null;
    }
}
