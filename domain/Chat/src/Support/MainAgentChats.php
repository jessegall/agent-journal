<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Contracts\MainAgentConversations as MainAgentChatsContract;
use App\Bus\Contracts\CommandBus;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Support\ActorReference;

/**
 * A new main agent's chat is the user's chat with it, opened through Core's one open command under the title the user
 * gave.
 */
final readonly class MainAgentChats implements MainAgentChatsContract
{
    public function __construct(private CurrentActor $actors, private CommandBus $commands) {}

    public function open(ActorReference $agent, string $title): string
    {
        return $this->commands->run(new OpenInboxCommand([$this->actors->actor(), $agent], $title));
    }
}
