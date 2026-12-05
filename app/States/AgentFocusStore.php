<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentFocus;
use App\States\Contracts\Work\AgentFocusStore as AgentFocusStoreContract;
use App\States\Contracts\Work\Focusable;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Each agent's focus kept in its own row, so a focused record holds nothing of the agents that focus on it.
 */
final readonly class AgentFocusStore implements AgentFocusStoreContract
{
    public function focus(ActorReference $agent, Focusable $focusable): void
    {
        $focusable->assertFocusable();
        AgentFocus::create($agent->id)->moveTo($focusable->focusIdentity());
    }

    public function clearFocus(ActorReference $agent, Focusable $focusable): void
    {
        AgentFocus::create($agent->id)->clear($focusable->focusIdentity());
    }

    public function focusOf(ActorReference $agent): Option
    {
        $focus = AgentFocus::query()->ofAgent($agent->id)->first();

        if ($focus === null) {
            return None::create();
        }

        return new Some($focus->record);
    }

    public function focusingAgentsOf(array $records): array
    {
        if ($records === []) {
            return [];
        }

        $focusingAgents = [];

        foreach (AgentFocus::query()->onRecords($records)->limit(count($records))->get() as $focus) {
            $focusingAgents[$focus->record->reference()] = ActorReference::ofClass(Agent::class, $focus->agent_id);
        }

        return $focusingAgents;
    }
}
