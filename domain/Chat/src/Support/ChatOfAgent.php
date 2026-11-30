<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Web\Contracts\AgentChatAddress;

/**
 * The viewer's chat with an agent opens on that agent's chat page.
 */
final readonly class ChatOfAgent implements AgentChatAddress
{
    public function address(string $agentId): string|null
    {
        return route('chat.agent-chat', ['agent' => $agentId], false);
    }
}
