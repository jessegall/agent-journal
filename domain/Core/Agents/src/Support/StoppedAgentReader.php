<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use Domain\Core\Agents\CleanUp\RetirementNotes;
use Domain\Core\Agents\Dto\StoppedAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which stopped agents the latest retirement check found still need attention.
 */
final readonly class StoppedAgentReader
{
    public function __construct(private RetirementNotes $notes) {}

    /**
     * The agents that need attention, oldest first, with the reason for each.
     *
     * @param  Collection<int, Agent>  $agents
     * @return list<StoppedAgent>
     */
    public function among(Collection $agents): array
    {
        if ($agents->isEmpty()) {
            return [];
        }

        $agentIds = $agents->pluck('id')->values()->all();
        $reasons = $this->notes->forAgents($agentIds);
        $selected = $agents->whereIn('id', array_keys($reasons))->sortBy('id');

        if ($selected->isEmpty()) {
            return [];
        }

        $selectedIds = $selected->pluck('id')->values()->all();
        $inboxes = AgentAssignment::query()->forChildren($selectedIds)->pluck('inbox_id', 'child_id');
        $stopped = [];

        foreach ($selected as $agent) {
            $stopped[] = new StoppedAgent(
                $agent->id,
                $agent->name,
                $agent->role,
                $inboxes[$agent->id],
                $reasons[$agent->id],
            );
        }

        return $stopped;
    }
}
