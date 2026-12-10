<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Layouts\Agents\AgentShowPageLayout;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Agents\AgentsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The actions the agent's page offers beside its header.
 *
 * @extends PageDataResolver<PageActionSetData>
 */
#[Scoped]
final class AgentActionsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly ChildPageRegistry $children,
    ) {}

    protected function resolveValue(): PageActionSetData
    {
        return $this->children->actionsOf(AgentShowPageLayout::class, $this->request->targetId());
    }
}
