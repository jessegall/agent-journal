<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\States\Contracts\Work\AgentFocusStore as AgentFocusStoreContract;
use App\States\Contracts\Work\Focusable;

/**
 * Each agent's focus kept in its own row, so a focused record holds nothing of the agents that focus on it.
 */
final readonly class AgentFocusStore implements AgentFocusStoreContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

    ) {}

    public function focus(ActorReference $agent, Focusable $focusable): void
    {
        $focusable->assertFocusable();
        $this->lockedAgentOf($agent)->focusOn($focusable->focusIdentity());
    }

    public function clearFocus(ActorReference $agent, Focusable $focusable): void
    {
        $this->lockedAgentOf($agent)->clearFocusOn($focusable->focusIdentity());
    }

    public function focusingAgentsOf(array $records): array
    {
        if ($records === []) {
            return [];
        }

        $focusingAgents = [];

        foreach (AgentResolver::focusedOnAnyOf($records)->many()->resolve()->pluck('focus') as $focus) {
            $focusingAgents[$focus->record->reference()] = ActorReference::ofClass(Agent::class, $focus->agent_id);
        }

        return $focusingAgents;
    }

    private function lockedAgentOf(ActorReference $agent): Agent
    {
        return AgentResolver::locking()->one($agent->id)->resolve();
    }
}
