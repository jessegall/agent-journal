<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Agents\AgentsRequest;
use App\Deprecated\Http\View\Agents\AgentListItemData;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Agents\Resolvers\SubagentListResolver;

/**
 * The subagents the agent the address names started, each a row that opens its own page.
 *
 * @extends PageDataResolver<list<ListPageItemData>>
 */
#[Scoped]
final class AgentSubagentItemsDataResolver extends PageDataResolver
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
