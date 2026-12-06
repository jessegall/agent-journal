<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use Domain\Chat\Data\SubagentData;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Support\ChatAgents;

/**
 * The agents one agent dispatched that the viewer may see, each with its status and how many it dispatched in turn; an
 * agent the viewer cannot see has none to read.
 */
final readonly class AgentSubagents
{
    public function __construct(private ChatAgents $agents) {}

    public function of(string $agentId): SubagentsData
    {
        $this->agents->visibleAgent($agentId);
        $parent = AgentResolver::oneById($agentId)->resolve();
        $childCounts = [];

        foreach (AgentResolver::listedChildrenOf($parent)->resolve() as $child) {
            $childCounts[$child->id] = $child->children_count;
        }

        $subagents = [];

        foreach ($this->agents->visibleAmong(array_keys($childCounts)) as $child) {
            $subagents[] = SubagentData::fromChatAgent($child, $childCounts[$child->agentId]);
        }

        return SubagentsData::from(['children' => $subagents]);
    }
}
