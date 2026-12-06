<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentFocus;
use App\Resolvers\Agents\AgentFocusResolver;
use App\States\Contracts\Work\AgentFocusStore as AgentFocusStoreContract;
use App\States\Contracts\Work\Focusable;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * Each agent's focus kept in its own row, so a focused record holds nothing of the agents that focus on it.
 */
final readonly class AgentFocusStore implements AgentFocusStoreContract
{
    public function __construct(
        #[Resolver]
        private AgentFocusResolver $agentFocusResolver,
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

    public function focusOf(ActorReference $agent): Option
    {
        $focus = $this->agentFocusResolver->forAgent($agent->id)->optional()->resolve();

        return $focus->map(static fn (AgentFocus $held) => $held->record);
    }

    public function focusingAgentsOf(array $records): array
    {
        if ($records === []) {
            return [];
        }

        $focusingAgents = [];

        foreach ($this->agentFocusResolver->onRecords($records)->many()->resolve() as $focus) {
            $focusingAgents[$focus->record->reference()] = ActorReference::ofClass(Agent::class, $focus->agent_id);
        }

        return $focusingAgents;
    }

    /**
     * The agent's focus, locked; a new, unsaved one when it focuses on nothing yet.
     */
    private function lockedFocusOf(ActorReference $agent): AgentFocus
    {
        $focus = $this->agentFocusResolver->forAgent($agent->id)->locked()->optional()->resolve();

        return $focus->getOrCall(fn (): AgentFocus => AgentFocus::create($agent->id));
    }
}
