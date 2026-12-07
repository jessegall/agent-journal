<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentFocus;
use App\Resolvers\Agents\AgentResolver;
use App\States\Contracts\Work\AgentFocusStore as AgentFocusStoreContract;
use App\States\Contracts\Work\Focusable;
use PhpOption\Option;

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
        $this->lockedFocusOf($agent)->moveTo($focusable->focusIdentity());
    }

    public function clearFocus(ActorReference $agent, Focusable $focusable): void
    {
        $this->lockedFocusOf($agent)->clear($focusable->focusIdentity());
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

    /**
     * The agent's focus, locked; a new, unsaved one when it focuses on nothing yet.
     */
    private function lockedFocusOf(ActorReference $agent): AgentFocus
    {
        $record = AgentResolver::locking()->one($agent->id)->resolve();
        $focus = Option::fromValue($record->focus);

        return $focus->getOrCall($record->createAgentFocus(...));
    }
}
