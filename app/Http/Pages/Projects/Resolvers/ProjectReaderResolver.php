<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\Resolver;
use App\Http\Requests\Connections\ProjectsRequest;
use App\Http\View\Projects\LinkedFolderSection;
use App\Http\View\Projects\ProjectAgentList;
use App\Http\View\Projects\ProjectReader;
use App\Http\View\Projects\ProjectWorktreeList;
use App\Projects\Data\ProjectData;
use App\Projects\Enums\ProjectFolderDiagnostic;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use Spatie\LaravelData\Optional;

/**
 * The project the Projects page shows beside the list, the first when none was chosen, with the agents that work in it,
 * the agents that may be given it and its worktrees; none when the owner has no project.
 *
 * @extends Resolver<ProjectReader|Optional>
 */
final class ProjectReaderResolver extends Resolver
{
    public function __construct(
        private readonly ListedProjectsResolver $projects,
        private readonly ProjectsRequest $request,
    ) {}

    public function resolve(): ProjectReader|Optional
    {
        $projects = $this->projects->resolve();
        $shownId = $this->request->shown() ?? ($projects[0]->id ?? null);
        $project = array_find($projects, fn (ProjectData $listed) => $listed->id === $shownId);

        if ($project === null) {
            return Optional::create();
        }

        $assigned = Agent::findListedInProject($project->id, $this->request->assignedPage());
        $folder = ProjectFolder::findReadyOfProject($project->id);
        $linked = HostMachineFolder::findLinkedOfProject($project->id);

        return ProjectReader::from([
            'project' => $project,
            'assigned' => ProjectAgentList::inProject($assigned, $project->id),
            'others' => $this->othersOf($project),
            'hasReadyFolder' => $folder !== null,
            'isDisconnectable' => $folder !== null || $linked !== null,
            'linkedFolder' => $this->linkedFolderOf($linked),
            'isWritable' => $folder !== null && $folder->allows_direct_write,
            'allowsWorktrees' => $folder !== null && $folder->allows_worktrees,
            'worktreeDiagnostic' => ProjectFolderDiagnostic::sentenceFor($folder?->worktree_diagnostic),
            'worktrees' => ProjectWorktreeList::of(
                ProjectWorktree::findPageOfProject($project->id, $this->request->worktreePage()),
            ),
        ]);
    }

    private function linkedFolderOf(HostMachineFolder|null $linked): LinkedFolderSection|Optional
    {
        if ($linked === null) {
            return Optional::create();
        }

        return LinkedFolderSection::fromHostMachineFolder($linked);
    }

    private function othersOf(ProjectData $project): ProjectAgentList
    {
        $others = Agent::findListedOutsideProject($project->id, $this->request->otherPage());

        return ProjectAgentList::outsideProject($others);
    }
}
