<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Drivers\DriverService;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Agents\AgentsRequest;
use App\Http\View\Agents\AgentListItemData;
use App\Resolvers\Agents\SubagentListResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The subagents the agent the address names started, each a row that opens its own page.
 *
 * @extends PageDataResolver<list<ListPageItemData>>
 */
#[Scoped]
final class AgentSubagentItemsResolver extends PageDataResolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly DriverService $drivers,
    ) {}

    /**
     * @return list<ListPageItemData>
     */
    protected function resolveValue(): array
    {
        $subagents = SubagentListResolver::ofAgent($this->request->targetId())->resolve();

        return array_map(fn (Agent $agent) => AgentListItemData::fromAgent($agent, $this->drivers), $subagents);
    }
}
