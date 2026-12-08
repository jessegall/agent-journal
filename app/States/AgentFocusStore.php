<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\FocusingAgentResolver;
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
        $locked = $this->lockedAgentOf($agent);
        $record = $focusable->focusIdentity();

        if (! $locked->hasAgentFocus()) {
            $locked->createAgentFocus($record);

            return;
        }

        $locked->getAgentFocus()->moveTo($record);
    }

    public function clearFocus(ActorReference $agent, Focusable $focusable): void
    {
        $locked = $this->lockedAgentOf($agent);
        $isFocused = $locked->hasAgentFocus() && $locked->getAgentFocus()->holds($focusable->focusIdentity());

        if ($isFocused) {
            $locked->deleteAgentFocus();
        }
    }

    public function focusingAgentsOf(array $records): array
    {
        if (! $this->hasRecords($records)) {
            return [];
        }

        $focusingAgents = [];

        $focusing = FocusingAgentResolver::onAnyOf($records)->resolve();

        foreach ($focusing->pluck('focus') as $focus) {
            $focusingAgents[$focus->record->reference()] = ActorReference::ofClass(Agent::class, $focus->agent_id);
        }

        return $focusingAgents;
    }

    private function lockedAgentOf(ActorReference $agent): Agent
    {
        return AgentResolver::one($agent->id)->locked()->resolve();
    }

    /**
     * @param  array<array-key, mixed>  $records
     *
     * @phpstan-assert-if-true !array{} $records
     */
    private function hasRecords(array $records): bool
    {
        return $records !== [];
    }
}
