<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Support\ActorReference;

/**
 * The chat a new main agent starts in, as Core sees it: Chat opens the user's pair chat with the agent under the title
 * given; without Chat there is no such chat and the start refuses.
 */
interface MainAgentChats
{
    /**
     * Opens the current user's pair chat with the new agent, named by the title, and answers its inbox.
     */
    public function open(ActorReference $agent, string $title): string;
}
