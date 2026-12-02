<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Http\Requests\Connections\ProjectsRequest;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Projects\ProjectFolder;
use App\Models\Projects\ProjectWorktree;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectExportRowData;
use App\Projects\ProjectExportCatalogue;
use App\Projects\Values\ProjectExport;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page: every project the owner has, and the one shown read beside them, the first when none was chosen.
 */
#[TypeScript]
final class ProjectsPage extends Data
{
    /**
     * @var list<ProjectData>
     */
    #[DataCollectionOf(ProjectData::class)]
    public readonly Lazy|array $projects;

    public readonly Lazy|ProjectReader|null $shown;

    /**
     * @var list<ProjectExportRowData>
     */
    #[DataCollectionOf(ProjectExportRowData::class)]
    public readonly Lazy|array $exports;

    /**
     * @var list<ProjectData>|null
     */
    #[Hidden]
    private array|null $listed = null;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ProjectDirectory::class)]
        public readonly ProjectDirectory $directory,
        #[Hidden, FromContainer(ProjectsRequest::class)]
        public readonly ProjectsRequest $request,
        #[Hidden, FromContainer(ProjectExportCatalogue::class)]
        public readonly ProjectExportCatalogue $catalogue,
    ) {
        $this->projects = Lazy::closure(fn () => $this->listed());
        $this->shown = Lazy::closure(fn () => $this->resolveShown());
        $this->exports = Lazy::closure(fn () => $this->resolveExports());
    }

    // ----------[ Resolvers ]----------

    private function resolveShown(): ProjectReader|null
    {
        $projects = $this->listed();
        $shownId = $this->request->shown() ?? ($projects[0]->id ?? null);
        $project = array_find($projects, fn (ProjectData $listed) => $listed->id === $shownId);

        if ($project === null) {
            return null;
        }

        $assigned = Agent::findListedInProject($project->id, $this->request->assignedPage());
        $folder = ProjectFolder::findReadyOfProject($project->id);

        $changes = AgentProjectChange::findLatestOfAgents(array_values(array_map(
            fn (Agent $agent) => $agent->id,
            $assigned->items(),
        )));

        return ProjectReader::from([
            'project' => $project,
            'assigned' => ProjectAgentList::inProject($assigned, $changes, $project->id),
            'others' => ProjectAgentList::outsideProject(
                Agent::findListedOutsideProject($project->id, $this->request->otherPage()),
                $project->id,
            ),
            'isGrantable' => $folder !== null,
            'isWritable' => $folder !== null && $folder->allows_direct_write,
            'allowsWorktrees' => $folder !== null && $folder->allows_worktrees,
            'worktreeDiagnostic' => $folder?->worktree_diagnostic,
            'worktrees' => ProjectWorktreeList::of(
                ProjectWorktree::findPageOfProject($project->id, $this->request->worktreePage()),
            ),
        ]);
    }

    /**
     * Every folder the installation exports, with the project each belongs to once connected; the page is the owner's
     * alone, so its machine paths reach no one else.
     *
     * @return list<ProjectExportRowData>
     */
    private function resolveExports(): array
    {
        $exports = $this->catalogue->all();
        $folders = ProjectFolder::findOfExports(array_map(fn (ProjectExport $export) => $export->id, $exports));

        return array_map(
            fn (ProjectExport $export) => ProjectExportRowData::fromExport($export, $folders[$export->id] ?? null),
            $exports,
        );
    }

    /**
     * @return list<ProjectData>
     */
    private function listed(): array
    {
        return $this->listed ??= $this->directory->listed();
    }
}
