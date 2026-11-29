<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Support\ActorReference;

/**
 * The conversation a new main agent starts in, as Core sees it: the conversation domain opens the user's pair conversation with the agent under the title
 * given; without the conversation domain there is no such conversation and the start refuses.
 */
interface MainAgentConversations
{
    /**
     * Opens the current user's pair conversation with the new agent, named by the title, and answers its inbox.
     */
    public function open(ActorReference $agent, string $title): string;
}
