<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Data\ProjectData;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Support\Collection;

/**
 * Every project a browser may choose, read once for the request however many parts of a page ask for it.
 *
 * @extends PageDataResolver<list<ProjectData>>
 */
#[ContainerScoped]
final class ProjectsDataResolver extends PageDataResolver
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ProjectResolver $projects,

    ) {}

    /**
     * @return list<ProjectData>
     */
    protected function resolveValue(): array
    {
        $projects = $this->projects->listed()->resolve()->values()->all();

        return array_values(ProjectData::collect($projects));
    }
}
