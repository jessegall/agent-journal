<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Agents\Models\Agent;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\SubagentData;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Support\ChatAgents;

/**
 * The agents one agent dispatched, each with its status and how many it dispatched in turn, read when the subagent
 * view opens or a branch of it unfolds; an agent the viewer cannot see has none to read.
 */
final readonly class SubagentsLoader
{
    public function __construct(private ChatAgents $agents) {}

    public function __invoke(AgentInput $input): SubagentsData
    {
        $this->agents->visibleAgent($input->agentId);
        $parent = Agent::findExisting($input->agentId);
        $childCounts = [];

        foreach (Agent::findListedChildrenOf($parent) as $child) {
            $childCounts[$child->id] = $child->children_count;
        }

        $subagents = [];

        foreach ($this->agents->visibleAmong(array_keys($childCounts)) as $child) {
            $subagents[] = SubagentData::fromChatAgent($child, $childCounts[$child->agentId]);
        }

        return SubagentsData::from(['children' => $subagents]);
    }
}
