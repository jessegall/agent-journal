<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Models\Agent;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Layouts\Agents\AgentShowPageLayout;
use App\Http\Pages\Agents\Data\AgentPageTargetData;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Agents\AgentsRequest;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\NewestRunningSessionResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The agent the address names, as the header of its page: its name, its live session, its actions and its tabs.
 *
 * @extends PageDataResolver<AgentPageTargetData>
 */
#[Scoped]
final class AgentPageTargetResolver extends PageDataResolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly ChildPageRegistry $children,
    ) {}

    protected function resolveValue(): AgentPageTargetData
    {
        $agent = AgentResolver::one($this->request->targetId())->resolve()->asResource();
        $liveSession = NewestRunningSessionResolver::of($agent->id)->resolve()->getOrElse(null);
        $actions = $this->children->actionsOf(AgentShowPageLayout::class, $agent->id);
        $tabs = $this->children->tabsOf(AgentShowPageLayout::class, ['agent' => $agent->id], $agent->id);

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
