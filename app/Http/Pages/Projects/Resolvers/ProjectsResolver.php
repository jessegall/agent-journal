<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Projects\Data\ProjectData;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Support\Collection;

/**
 * Every project a browser may choose, read once for the request however many parts of a page ask for it.
 *
 * @extends PageDataResolver<list<ProjectData>>
 */
// ----------[ Scopes ]----------

#[Scoped(Project::class, new PredicateScope('listed'))]

// ----------[ Attributes ]----------

#[ContainerScoped]
final class ProjectsResolver extends PageDataResolver
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private readonly ProjectResolver $projects,

    ) {}

    /**
     * @return list<ProjectData>
     */
    protected function resolveValue(): array
    {
        $projects = $this->projects->resolve()->values()->all();

        return array_values(ProjectData::collect($projects));
    }
}
