<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\Agents\AgentGeneralPage;
use App\Http\Pages\Agents\AgentListItem;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;

/**
 * The subagents the agent the address names started, each a row that opens its own page.
 *
 * @extends Resolver<list<ListPageRowData>>
 */
final class AgentSubagentsResolver extends Resolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly AgentListItem $items,
    ) {}

    /**
     * @return list<ListPageRowData>
     */
    public function resolve(): array
    {
        $subagents = Agent::findSubagentsOf($this->request->targetId());

        return array_map($this->rowOf(...), $subagents);
    }

    private function rowOf(Agent $agent): ListPageRowData
    {
        $href = route(AgentGeneralPage::ROUTE, ['agent' => $agent->id], false);

        return $this->items->of($agent, $href);
    }
}
