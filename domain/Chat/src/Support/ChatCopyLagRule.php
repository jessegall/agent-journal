<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Chat\Models\ChatSettings;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\CopyLagRule;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Keeps it quiet that the copy of an agent is behind when a chat that shows the agent has the setting off.
 */
final readonly class ChatCopyLagRule implements CopyLagRule
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private ChatAgentReader $chatAgents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isBehindOnPurpose(string $actorId): bool
    {
        $filters = InboxFilters::forActor($this->actors->actorOf($actorId))->withMembers();
        $chats = $this->inboxes->findMany($filters);

        // The chat of a subagent has its parent in it too, whose own copy the setting is not about.
        $chatIds = $chats->filter(fn (InboxContract $chat): bool => $this->isShownIn($chat, $actorId))->pluck('id');

        return ChatSettings::query()->inChats($chatIds->values()->all())->silentWhenBehind()->exists();
    }

    /**
     * Whether the agent is the one the chat shows.
     */
    private function isShownIn(InboxContract $chat, string $actorId): bool
    {
        return $this->chatAgents->agentOf($chat)->map(
            static fn (AgentContract $agent): bool => $agent->actorId === $actorId,
        )->getOrElse(false);
    }
}
