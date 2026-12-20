<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Reads the one agent a chat shows, so every part of the chat page names the same agent.
 */
final readonly class ChatAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private PresenceReader $presence,
    ) {}

    /**
     * The chat's agent, the newest when it has several; none for a chat without one.
     *
     * @param  InboxContract  $inbox
     * @return Option<AgentContract>
     */
    public function agentOf(InboxContract $inbox): Option
    {
        $filters = AgentFilters::forActors($inbox->memberActorIds())->limit(1);

        return Option::fromValue($this->agents->findMany($filters)->first());
    }

    /**
     * Whether the chat has an agent and it is away.
     */
    public function isAgentAway(InboxContract $inbox): bool
    {
        return $this->agentOf($inbox)
            ->map(fn (AgentContract $agent): AgentStatus => $this->agents->statusIn($agent->actorId, $inbox->id))
            ->filter($this->isAway(...))
            ->isDefined();
    }

    /**
     * Whether the agent runs in a place of its own and is offline.
     */
    public function isAway(AgentStatus $status): bool
    {
        return $status->runsElsewhere && ! $this->presence->isOnline($status->actorId);
    }
}
