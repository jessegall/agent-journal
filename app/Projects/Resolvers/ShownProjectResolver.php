<?php

declare(strict_types=1);

namespace App\Projects\Resolvers;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentProjectChange;
use App\Http\Pages\Resolver;
use App\Http\Requests\Connections\ProjectsRequest;
use App\Http\View\Projects\ProjectAgentList;
use App\Http\View\Projects\ProjectReader;
use App\Http\View\Projects\ProjectWorktreeList;
use App\Projects\Data\ProjectData;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;

/**
 * The project the Projects page shows beside the list, the first when none was chosen, with its agents, its folder's
 * grants and its worktrees; none when the owner has no project.
 *
 * @extends Resolver<ProjectReader|null>
 */
final class ShownProjectResolver extends Resolver
{
    public function __construct(private readonly ListedProjectsResolver $projects, private readonly ProjectsRequest $request) {}

    public function resolve(): ProjectReader|null
    {
        $projects = $this->projects->resolve();
        $shownId = $this->request->shown() ?? ($projects[0]->id ?? null);
        $project = array_find($projects, fn (ProjectData $listed) => $listed->id === $shownId);

        if ($project === null) {
            return null;
        }

        $assigned = Agent::findListedInProject($project->id, $this->request->assignedPage());
        $folder = ProjectFolder::findReadyOfProject($project->id);

        $ids = array_values(array_map(fn (Agent $agent) => $agent->id, $assigned->items()));

        $changes = AgentProjectChange::findLatestOfAgents($ids);

        return ProjectReader::from([
            'project' => $project,
            'assigned' => ProjectAgentList::inProject($assigned, $changes, $project->id),
            'others' => $this->othersOf($project),
            'isGrantable' => $folder !== null,
            'isWritable' => $folder !== null && $folder->allows_direct_write,
            'allowsWorktrees' => $folder !== null && $folder->allows_worktrees,
            'worktreeDiagnostic' => $folder?->worktree_diagnostic,
            'worktrees' => ProjectWorktreeList::of(
                ProjectWorktree::findPageOfProject($project->id, $this->request->worktreePage()),
            ),
        ]);
    }

    private function othersOf(ProjectData $project): ProjectAgentList
    {
        $others = Agent::findListedOutsideProject($project->id, $this->request->otherPage());

        return ProjectAgentList::outsideProject($others, $project->id);
    }
}
