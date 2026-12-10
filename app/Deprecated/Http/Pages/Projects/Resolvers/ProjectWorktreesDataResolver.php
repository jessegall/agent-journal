<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Connections\ProjectsRequest;
use App\Deprecated\Http\View\Projects\ProjectWorktreeList;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The page of the agents' worktrees in the project the address names.
 *
 * @extends PageDataResolver<ProjectWorktreeList>
 */
#[Scoped]
final class ProjectWorktreesDataResolver extends PageDataResolver
{
    /**
     * How many worktrees one page of the project's worktrees lists.
     */
    private const int WORKTREE_PAGE_SIZE = 20;

    public function __construct(
        private readonly ProjectsRequest $request,
    ) {}

    protected function resolveValue(): ProjectWorktreeList
    {
        $project = ProjectResolver::one($this->request->targetId())->resolve();
        $page = $project->worktreePage($this->request->worktreePage(), self::WORKTREE_PAGE_SIZE);
        $worktrees = $page->setPageName(ProjectsRequest::WORKTREE_PAGE)->appends($this->request->pagerQuery());

        return ProjectWorktreeList::of($worktrees);
    }
}
