<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\HostMachineFolderResource;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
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

        #[Many, Load('linkedFolder')]
        private readonly ProjectResolver $projects,

    ) {}

    /**
     * @return list<HostMachineFolderResource>
     */
    protected function resolveValue(): array
    {
        $projects = $this->projects->havingLinkedFolder()->resolve();

        $folders = [];

        foreach ($projects as $project) {
            $folders[] = $project->linkedFolder->asResource();
        }

        return $folders;
    }
}
