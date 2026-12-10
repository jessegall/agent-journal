<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Connections\ProjectsRequest;
use App\Deprecated\Http\View\Projects\ProjectAgentList;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Projects\Resolvers\AssignedAgentPageResolver;

/**
 * The page of agents that work in the project the address names.
 *
 * @extends PageDataResolver<ProjectAgentList>
 */
#[Scoped]
final class AssignedAgentsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProjectsRequest $request,
    ) {}

    protected function resolveValue(): ProjectAgentList
    {
        $projectId = $this->request->targetId();
        $page = AssignedAgentPageResolver::of($projectId, $this->request->assignedPage())->resolve();
        $assigned = $page->setPageName(ProjectsRequest::ASSIGNED_PAGE)->appends($this->request->pagerQuery());

        return ProjectAgentList::inProject($assigned, $projectId);
    }
}
