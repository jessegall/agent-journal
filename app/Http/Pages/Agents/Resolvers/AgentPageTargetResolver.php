<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Http\Layouts\Agents\AgentShowPageLayout;
use App\Http\Pages\Agents\Data\AgentPageTargetData;
use App\Http\Pages\ChildPages\ChildPageRegistry;
use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;

/**
 * The agent the address names, as the header of its page: its name, its live session, its actions and its tabs.
 *
 * @extends Resolver<AgentPageTargetData>
 */
final class AgentPageTargetResolver extends Resolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly ChildPageRegistry $children,
    ) {}

    public function resolve(): AgentPageTargetData
    {
        $agent = Agent::resolveResourceOf($this->request->targetId());
        $liveSession = AgentSession::resolveLiveResourceOf($agent->id);
        $actions = $this->children->actionsOf(AgentShowPageLayout::class, $agent->id);
        $tabs = ChildPageTabData::tabsOf(AgentShowPageLayout::childPages(), ['agent' => $agent->id], $agent->id);

        return new AgentPageTargetData(
            id: $agent->id,
            name: $agent->name,
            isRetired: $agent->retiredAt !== null,
            liveSessionId: $liveSession?->id,
            actions: $actions,
            tabs: $tabs,
        );
    }
}
