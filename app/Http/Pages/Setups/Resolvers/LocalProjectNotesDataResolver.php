<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Installation\Contracts\AppContext;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Support\Collection;

/**
 * The notes of the setup's account step on a hosted journal: each project linked from the owner's machine runs there
 * on its login, so it needs no account.
 *
 * @extends PageDataResolver<list<string>>
 */
#[ContainerScoped]
final class LocalProjectNotesDataResolver extends PageDataResolver
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $linkedProjects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProjectResolver::HAVING_LINKED_FOLDER)]
        private readonly ProjectResolver $linkedProjects,

        // ----------[ Dependencies ]----------

        private readonly AppContext $installation,

    ) {}

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        if (! $this->installation->isHosted()) {
            return [];
        }

        return $this->linkedProjects->resolve()
            ->map(static fn (Project $project) => self::noteOf($project))
            ->values()
            ->all();
    }

    private static function noteOf(Project $project): string
    {
        return "{$project->label} runs on your machine and uses its login there. It needs no account.";
    }
}
