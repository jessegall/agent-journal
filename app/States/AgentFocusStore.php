<?php

declare(strict_types=1);

namespace App\States;

use PhpOption\Option;
use App\Resolvers\Agents\AgentResolver;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentFocus;
use App\States\Contracts\Work\AgentFocusStore as AgentFocusStoreContract;
use App\States\Contracts\Work\Focusable;
use App\Support\Resolver\Attributes\Resolver;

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
        $focus = Option::fromValue(AgentResolver::locking()->one($agent->id)->resolve()->focus);

        return $focus->getOrCall(fn (): AgentFocus => AgentFocus::create($agent->id));
    }
}
