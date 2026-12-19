<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Presence\PresenceReader;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\AgentStatusReader;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Reads the one agent a chat shows, so every part of the chat page names the same agent.
 */
final readonly class ChatAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private AgentStatusReader $statuses,
        private PresenceReader $presence,
    ) {}

    /**
     * The chat's agent, the newest when it has several; none for a chat without one.
     *
     * @param  InboxResource  $inbox
     * @return Option<AgentResource>
     */
    public function agentOf(InboxResource $inbox): Option
    {
        return $this->agents->newestOfActorIds($this->inboxes->memberIdsOf($inbox->id));
    }

    /**
     * The chat's agent while it is away; none when it is here or the chat has none.
     *
     * @param  InboxResource  $inbox
     * @return Option<AgentResource>
     */
    public function awayAgentOf(InboxResource $inbox): Option
    {
        return $this->agentOf($inbox)->filter($this->isAway(...));
    }

    /**
     * Whether the agent runs in a place of its own and is offline.
     */
    public function isAway(AgentResource $agent): bool
    {
        return $this->statuses->runsElsewhere($agent->actorId) && ! $this->presence->isOnline($agent->actorId);
    }
}
