<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Connections\ProjectsRequest;
use App\Http\View\Projects\LinkedFolderSection;
use App\Http\View\Projects\ProjectAgentList;
use App\Http\View\Projects\ProjectPageTargetData;
use App\Http\View\Projects\ProjectWorktreeList;
use App\Projects\Data\ProjectData;
use App\Projects\Enums\ProjectFolderDiagnostic;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\HostMachineFolderResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectWorktreeResolver;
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
        private readonly ProjectsRequest $request,
    ) {}

    protected function resolveValue(): ProjectPageTargetData
    {
        $targetId = $this->request->targetId();
        $project = $this->listedProject($targetId);

        $query = $this->request->pagerQuery();
        $assignedPage = AgentResolver::listedInProject($project->id, $this->request->assignedPage())->resolve();
        $assigned = $assignedPage->setPageName(ProjectsRequest::ASSIGNED_PAGE)->appends($query);
        $othersPage = AgentResolver::listedOutsideProject($project->id, $this->request->otherPage())->resolve();
        $others = $othersPage->setPageName(ProjectsRequest::OTHER_PAGE)->appends($query);
        $worktreesPage = ProjectWorktreeResolver::pageForProject($project->id, $this->request->worktreePage())->resolve();
        $worktrees = $worktreesPage->setPageName(ProjectsRequest::WORKTREE_PAGE)->appends($query);
        $folder = ProjectFolderResolver::readyForProject($project->id)->optional()->resolve()->getOrElse(null);
        $linked = HostMachineFolderResolver::linkedForProject($project->id)->optional()->resolve()->getOrElse(null);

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

    /**
     * The listed project of the address, read alone; one that is not listed, or whose folder was removed, is not found.
     */
    private function listedProject(string $id): ProjectData
    {
        $listed = Project::query()->withoutRemovedFolder()->whereKey($id)->option();

        return $listed->map(ProjectData::from(...))->getOrThrow(new NotFoundHttpException());
    }
}
