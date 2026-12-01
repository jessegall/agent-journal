<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\AgentConversations;
use App\Exceptions\AgentConversationUnavailable;
use App\Support\ActorReference;

/**
 * The conversations while the conversation domain is not installed: a new conversation cannot open, so its start refuses before anything is kept.
 */
final readonly class UnavailableAgentConversations implements AgentConversations
{
    public function open(ActorReference $agent, string $title): string
    {
        throw AgentConversationUnavailable::withoutConversation();
    }
}
