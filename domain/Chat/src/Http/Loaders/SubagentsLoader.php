<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Agents\Models\Agent;
use App\Sessions\Contracts\AgentDirectory;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\SubagentData;
use Domain\Chat\Data\SubagentsData;

/**
 * The agents one agent dispatched, each with its status and how many it dispatched in turn, read when the subagent
 * view opens or a branch of it unfolds; an agent the viewer cannot see has none to read.
 */
final readonly class SubagentsLoader
{
    public function __construct(private AgentDirectory $agents) {}

    public function __invoke(AgentInput $input): SubagentsData
    {
        $this->agents->visibleAgent($input->agentId);
        $parent = Agent::findExisting($input->agentId);
        $childIds = array_map($this->idOf(...), Agent::findChildrenOf($parent));
        $childCounts = Agent::countChildrenAmong($childIds);
        $subagents = [];

        foreach ($this->agents->visibleAmong($childIds) as $child) {
            $subagents[] = SubagentData::fromHomeAgent($child, $childCounts[$child->agentId]);
        }

        return SubagentsData::from(['children' => $subagents]);
    }

    private function idOf(Agent $agent): string
    {
        return $agent->id;
    }
}
