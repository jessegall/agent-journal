<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Presence\PresenceReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\Agents;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Reads the one agent a chat shows, so every part of the chat page names the same agent.
 */
final readonly class ChatAgentReader
{
    public function __construct(
        private Agents $agents,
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
        $newest = AgentFilters::forActors($inbox->memberActorIds())->limit(1);

        return Option::fromValue($this->agents->findMany($newest)->first());
    }

    /**
     * The chat's agent while it is away; none when it is here or the chat has none.
     *
     * @param  InboxContract  $inbox
     * @return Option<AgentContract>
     */
    public function awayAgentOf(InboxContract $inbox): Option
    {
        return $this->agentOf($inbox)->filter($this->isAwayFrom(?, $inbox));
    }

    /**
     * Whether the agent runs in a place of its own and is offline.
     */
    public function isAwayFrom(AgentContract $agent, InboxContract $inbox): bool
    {
        $status = $this->agents->statusIn($agent->actorId, $inbox->id);

        return $status->runsElsewhere && ! $this->presence->isOnline($agent->actorId);
    }
}
