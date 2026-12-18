<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\AgentRunnerResolver;
use App\Engine\Options\Option;
use App\Engine\Presence\PresenceReader;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Reads the one agent a chat shows, so every part of the chat page names the same agent.
 */
final readonly class ChatAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private AgentRunnerResolver $runners,
        private PresenceReader $presence,
    ) {}

    /**
     * The chat's agent, the newest when it has several; none for a chat without one.
     *
     * @param  Inbox  $inbox
     * @return Option<Agent>
     */
    public function agentOf(Inbox $inbox): Option
    {
        return $this->agents->newestOfActorIds($this->inboxes->memberIdsOf($inbox->id));
    }

    /**
     * The chat's agent while it is away; none when it is here or the chat has none.
     *
     * @param  Inbox  $inbox
     * @return Option<Agent>
     */
    public function awayAgentOf(Inbox $inbox): Option
    {
        return $this->agentOf($inbox)->filter($this->isAway(...));
    }

    /**
     * Whether the agent runs in a place of its own and is offline.
     */
    public function isAway(Agent $agent): bool
    {
        $isElsewhere = $this->runners->claimingRunnerOf($agent->actor_id)->isDefined();

        return $isElsewhere && ! $this->presence->isOnline($agent->actor_id);
    }
}
