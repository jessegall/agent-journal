<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AwayActorIds;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the one agent a chat shows, so every part of the chat page names the same agent.
 */
#[Scoped]
final readonly class ChatAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private AwayActorIds $away,
        private KnownAgents $knownAgents,
    ) {}

    /**
     * The chat's agent, the newest when it has several; none for a chat without one.
     *
     * @param  InboxContract  $inbox
     * @return Option<AgentContract>
     */
    public function agentOf(InboxContract $inbox): Option
    {
        return Option::fromValue($this->knownAgents->among($inbox->memberActorIds())->first());
    }

    /**
     * Whether the chat has an agent and it is away.
     */
    public function isAgentAway(InboxContract $inbox): bool
    {
        return $this->agentOf($inbox)
            ->filter($this->isAway(...))
            ->isDefined();
    }

    /**
     * Whether the agent has a place of its own and is not there.
     */
    private function isAway(AgentContract $agent): bool
    {
        return $this->agents->findMany(AgentFilters::all()->only($agent->id), $this->away) !== [];
    }
}
