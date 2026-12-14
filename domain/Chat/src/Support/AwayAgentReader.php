<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\AgentRunnerResolver;
use App\Engine\Presence\PresenceReader;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

/**
 * Finds the agent of a chat that is away: it runs in a place of its own, not in the journal's containers,
 * and gives no sign from there.
 */
final readonly class AwayAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private AgentRunnerResolver $runners,
        private PresenceReader $presence,
    ) {}

    /**
     * The chat's agent that is away; none when the chat has no such agent.
     *
     * @param  Inbox  $inbox
     * @return Option<Agent>
     */
    public function agentOf(Inbox $inbox): Option
    {
        $agents = $this->agents->forActorIds($inbox->memberActorIds());

        return Option::fromValue($agents->first($this->isAway(...)));
    }

    /**
     * Whether the agent runs in a place of its own and is offline.
     */
    private function isAway(Agent $agent): bool
    {
        $isElsewhere = $this->runners->claimingRunnerOf($agent->actor_id)->isDefined();

        return $isElsewhere && ! $this->presence->isOnline($agent->actor_id);
    }
}
