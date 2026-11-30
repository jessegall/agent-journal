<?php

declare(strict_types=1);

namespace App\Web\Contracts;

/**
 * Where the viewer's chat with an agent opens: the page a domain shows it on, or none while no domain offers chats.
 */
interface AgentChatAddress
{
    public function address(string $agentId): string|null;
}
