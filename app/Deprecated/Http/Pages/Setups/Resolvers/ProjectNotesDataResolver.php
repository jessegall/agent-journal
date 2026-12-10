<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Support\Collection;

/**
 * The notes of the setup's account step on a hosted journal: each project linked from the owner's machine runs there
 * on its login, so it needs no account.
 *
 * @extends PageDataResolver<list<string>>
 */
#[ContainerScoped]
final class ProjectNotesDataResolver extends PageDataResolver
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ProjectResolver $projects,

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

        $notes = $this->projects->havingLinkedFolder()->resolve()->map(static fn (Project $project) => self::noteOf($project));

        return array_values($notes->all());
    }

    private static function noteOf(Project $project): string
    {
        return "{$project->label} runs on your machine and uses its login there. It needs no account.";
    }
}
