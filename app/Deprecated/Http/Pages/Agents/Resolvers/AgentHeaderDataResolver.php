<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Resolvers;

use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;
use App\Deprecated\Http\Pages\Agents\Data\AgentHeaderData;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Agents\AgentsRequest;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The agent the address names, as the header of its page: its name, whether it is retired and its tabs.
 *
 * @extends PageDataResolver<AgentHeaderData>
 */
#[Scoped]
final class AgentHeaderDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly ChildPageRegistry $children,
    ) {}

    protected function resolveValue(): AgentHeaderData
    {
        $agent = AgentResolver::one($this->request->targetId())->resolve()->asResource();
        $tabs = $this->children->tabsOf(AgentShowPageLayout::class, ['agent' => $agent->id], $agent->id);

        return new AgentHeaderData(
            id: $agent->id,
            name: $agent->name,
            isRetired: $agent->retiredAt !== null,
            tabs: $tabs,
        );
    }
}
