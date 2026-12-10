<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Data\ProjectChoiceData;
use App\Deprecated\Projects\Data\ProjectData;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Resolvers\Projects\ProjectFolderResolver;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Support\Collection;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectsDataResolver;

/**
 * @extends PageDataResolver<list<ProjectChoiceData>>
 */
#[ContainerScoped]
final class ProjectChoicesDataResolver extends PageDataResolver
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $linkedProjects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('linkedFolder')]
        private readonly ProjectResolver $linkedProjects,

        // ----------[ Dependencies ]----------

        private readonly ProjectsDataResolver $projects,
        private readonly ProjectExportCatalogue $exports,

    ) {}

    /**
     * @return list<ProjectChoiceData>
     */
    protected function resolveValue(): array
    {
        $projects = $this->projects->resolve();

        if (! $this->hasProjects($projects)) {
            return [];
        }

        $ids = array_map(fn (ProjectData $project) => $project->id, $projects);
        $folders = ProjectFolderResolver::readyForProjects($ids)->resolve();
        $paths = $this->folderPaths();
        $machinePaths = $this->machineFolderPaths();

        return array_map(
            fn (ProjectData $project) => $this->choiceOf($project, $folders, $paths, $machinePaths),
            $projects,
        );
    }

    /**
     * A project linked to a folder of another machine names that folder; one the journal reaches names its own.
     *
     * @param  array<string, ProjectFolder>  $folders
     * @param  array<string, string>  $paths
     * @param  array<string, string>  $machinePaths
     */
    private function choiceOf(
        ProjectData $project,
        array $folders,
        array $paths,
        array $machinePaths,
    ): ProjectChoiceData {
        $folder = $folders[$project->id] ?? null;
        $folderPath = $folder === null ? null : ($paths[$folder->export_id] ?? null);
        $shownPath = $folderPath ?? $machinePaths[$project->id] ?? null;

        return ProjectChoiceData::forProject($project, $folder, $shownPath);
    }

    /**
     * Where each project linked from another machine lives there, by project: the machine's name and its path.
     *
     * @return array<string, string>
     */
    private function machineFolderPaths(): array
    {
        $paths = [];

        foreach ($this->linkedProjects->havingLinkedFolder()->resolve() as $project) {
            $linked = $project->linkedFolder->asResource();
            $paths[$linked->projectId] = "{$linked->hostMachineName}: {$linked->path}";
        }

        return $paths;
    }

    /**
     * The path on the machine of each folder the journal can reach, by its export.
     *
     * @return array<string, string>
     */
    private function folderPaths(): array
    {
        return array_column($this->exports->all(), 'hostPath', 'id');
    }

    /**
     * @phpstan-assert-if-true !array{} $projects
     */
    private function hasProjects(mixed $projects): bool
    {
        return $projects !== [];
    }
}
