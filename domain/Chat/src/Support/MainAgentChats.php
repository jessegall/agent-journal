<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Agents\Contracts\MainAgentChats as MainAgentChatsContract;
use App\Support\ActorReference;

/**
 * A new main agent's chat is the user's pair chat with it, opened under the title the user gave.
 */
final readonly class MainAgentChats implements MainAgentChatsContract
{
    public function __construct(private ChatDirectory $chats) {}

    public function open(ActorReference $agent, string $title): string
    {
        return $this->chats->pairNamed($agent, $title);
    }
}
