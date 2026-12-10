<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Projects\Models\Project;
use App\Projects\Resources\HostMachineFolderResource;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Support\Collection;

/**
 * The folders linked from other machines, each with its project, its machine's name and its path there; the page is
 * the owner's alone, so the paths reach no one else.
 *
 * @extends PageDataResolver<list<HostMachineFolderResource>>
 */
#[ContainerScoped]
final class MachineFoldersDataResolver extends PageDataResolver
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('linkedFolder'), Scoped(ProjectResolver::HAVING_LINKED_FOLDER)]
        private readonly ProjectResolver $projects,

    ) {}

    /**
     * @return list<HostMachineFolderResource>
     */
    protected function resolveValue(): array
    {
        $projects = $this->projects->resolve();

        $folders = [];

        foreach ($projects as $project) {
            $folders[] = $project->linkedFolder->asResource();
        }

        return $folders;
    }
}
