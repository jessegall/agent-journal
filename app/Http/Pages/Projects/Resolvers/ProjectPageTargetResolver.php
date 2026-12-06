<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Connections\ProjectsRequest;
use App\Http\View\Projects\LinkedFolderSection;
use App\Http\View\Projects\ProjectAgentList;
use App\Http\View\Projects\ProjectPageTargetData;
use App\Http\View\Projects\ProjectWorktreeList;
use App\Projects\Data\ProjectData;
use App\Projects\Enums\ProjectFolderDiagnostic;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The project a project's page is about, with the agents that work in it, the agents that may be given it and its
 * worktrees; a project the owner does not have is not found.
 *
 * @extends PageDataResolver<ProjectPageTargetData>
 */
#[Scoped]
final class ProjectPageTargetResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProjectsResolver $projects,
        private readonly ProjectsRequest $request,
    ) {}

    protected function resolveValue(): ProjectPageTargetData
    {
        $targetId = $this->request->targetId();
        $project = array_find($this->projects->resolve(), fn (ProjectData $listed) => $listed->id === $targetId);

        if ($project === null) {
            throw new NotFoundHttpException();
        }

        $query = $this->request->pagerQuery();
        $assigned = Agent::findListedInProject($project->id, $this->request->assignedPage())
            ->setPageName(ProjectsRequest::ASSIGNED_PAGE)->appends($query);
        $others = Agent::findListedOutsideProject($project->id, $this->request->otherPage())
            ->setPageName(ProjectsRequest::OTHER_PAGE)->appends($query);
        $worktrees = ProjectWorktree::findPageOfProject($project->id, $this->request->worktreePage())
            ->setPageName(ProjectsRequest::WORKTREE_PAGE)->appends($query);
        $folder = ProjectFolder::findReadyOfProject($project->id);
        $linked = HostMachineFolder::findLinkedOfProject($project->id);

        return ProjectPageTargetData::from([
            'project' => $project,
            'assigned' => ProjectAgentList::inProject($assigned, $project->id),
            'others' => ProjectAgentList::outsideProject($others),
            'hasReadyFolder' => $folder !== null,
            'isDisconnectable' => $folder !== null || $linked !== null,
            'linkedFolder' => $this->linkedFolderOf($linked),
            'isWritable' => $folder !== null && $folder->allows_direct_write,
            'allowsWorktrees' => $folder !== null && $folder->allows_worktrees,
            'worktreeDiagnostic' => ProjectFolderDiagnostic::sentenceFor($folder?->worktree_diagnostic),
            'worktrees' => ProjectWorktreeList::of($worktrees),
        ]);
    }

    private function linkedFolderOf(HostMachineFolder|null $linked): LinkedFolderSection|Optional
    {
        if ($linked === null) {
            return Optional::create();
        }

        return LinkedFolderSection::fromHostMachineFolder($linked);
    }
}
