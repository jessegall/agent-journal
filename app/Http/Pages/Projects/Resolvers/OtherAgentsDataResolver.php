<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Connections\ProjectsRequest;
use App\Http\View\Projects\ProjectAgentList;
use Illuminate\Container\Attributes\Scoped;

/**
 * The page of agents that work outside the project the address names, who may be given it.
 *
 * @extends PageDataResolver<ProjectAgentList>
 */
#[Scoped]
final class OtherAgentsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProjectsRequest $request,
    ) {}

    protected function resolveValue(): ProjectAgentList
    {
        $page = OtherAgentPageResolver::of($this->request->targetId(), $this->request->otherPage())->resolve();
        $others = $page->setPageName(ProjectsRequest::OTHER_PAGE)->appends($this->request->pagerQuery());

        return ProjectAgentList::outsideProject($others);
    }
}
