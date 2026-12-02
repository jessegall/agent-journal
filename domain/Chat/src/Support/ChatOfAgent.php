<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Http\Contracts\AgentConversationAddress;
use App\Support\ActorReference;

/**
 * The viewer's chat with an agent opens on that chat's own page, addressed by its inbox; with no such chat yet there is
 * none to open.
 */
final readonly class ChatOfAgent implements AgentConversationAddress
{
    public function __construct(private ChatDirectory $chats, private CurrentActor $actors) {}

    public function address(string $agentId): string|null
    {
        $chat = $this->chats->existingOf([$this->actors->actor(), ActorReference::ofClass(Agent::class, $agentId)]);

        if ($chat === null) {
            return null;
        }

        return route('chat.conversation', ['conversation' => $chat->id], false);
    }
}
