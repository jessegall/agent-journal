<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Data\ProjectChoiceData;
use App\Projects\Data\ProjectData;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectExportCatalogue;

/**
 * @extends Resolver<list<ProjectChoiceData>>
 */
final class ProjectChoicesResolver extends Resolver
{
    public function __construct(
        private readonly ListedProjectsResolver $projects,
        private readonly ProjectExportCatalogue $exports,
    ) {}

    /**
     * @return list<ProjectChoiceData>
     */
    public function resolve(): array
    {
        $projects = $this->projects->resolve();

        if ($projects === []) {
            return [];
        }

        $ids = array_map(fn (ProjectData $project) => $project->id, $projects);
        $folders = ProjectFolder::findReadyOfProjects($ids);
        $paths = $this->folderPaths();

        return array_map(
            fn (ProjectData $project) => $this->choiceOf($project, $folders, $paths),
            $projects,
        );
    }

    /**
     * @param  array<string, ProjectFolder>  $folders
     * @param  array<string, string>  $paths
     */
    private function choiceOf(ProjectData $project, array $folders, array $paths): ProjectChoiceData
    {
        $folder = $folders[$project->id] ?? null;
        $folderPath = $folder === null ? null : ($paths[$folder->export_id] ?? null);

        return ProjectChoiceData::forProject($project, $folder, $folderPath);
    }

    /**
     * The path on the computer of each folder the journal can reach, by its export.
     *
     * @return array<string, string>
     */
    private function folderPaths(): array
    {
        return array_column($this->exports->all(), 'hostPath', 'id');
    }
}
