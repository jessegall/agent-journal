<?php

declare(strict_types=1);

namespace App\Web;

use App\Web\Contracts\AgentChatAddress;

/**
 * An agent's chat address while no domain offers chats, such as with the chat switched off: there is none to open.
 */
final readonly class NoAgentChatAddress implements AgentChatAddress
{
    public function address(string $agentId): string|null
    {
        return null;
    }
}
