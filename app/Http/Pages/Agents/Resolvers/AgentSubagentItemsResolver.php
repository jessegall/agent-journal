<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\Agents\AgentListItem;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;

/**
 * The subagents the agent the address names started, each a row that opens its own page.
 *
 * @extends Resolver<list<ListPageItemData>>
 */
final class AgentSubagentItemsResolver extends Resolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly AgentListItem $items,
    ) {}

    /**
     * @return list<ListPageItemData>
     */
    public function resolve(): array
    {
        $subagents = Agent::findSubagentsOf($this->request->targetId());

        return array_map($this->items->of(...), $subagents);
    }
}
