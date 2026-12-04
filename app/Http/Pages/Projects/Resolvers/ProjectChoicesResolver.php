<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Data\ProjectChoiceData;
use App\Projects\Data\ProjectData;
use App\Projects\Models\ProjectFolder;

/**
 * @extends Resolver<list<ProjectChoiceData>>
 */
final class ProjectChoicesResolver extends Resolver
{
    public function __construct(private readonly ListedProjectsResolver $projects) {}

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

        return array_map(
            fn (ProjectData $project) => ProjectChoiceData::forProject($project, $folders[$project->id] ?? null),
            $projects,
        );
    }
}
