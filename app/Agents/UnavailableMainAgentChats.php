<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\MainAgentChats;
use App\Exceptions\AgentChatUnavailable;
use App\Support\ActorReference;

/**
 * The chats while Chat is not installed: a new chat cannot open, so its start refuses before anything is kept.
 */
final readonly class UnavailableMainAgentChats implements MainAgentChats
{
    public function open(ActorReference $agent, string $title): string
    {
        throw AgentChatUnavailable::withoutChat();
    }
}
