<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Dtos\Support\ProjectKeySelection;
use App\Projects\Models\Project;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * The project under a key; a key no project has is refused.
 *
 * @extends AbstractResolver<Project>
 */
final class KeyedProjectResolver extends AbstractResolver
{
    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(ProjectResolver::WITH_KEY)]
        private readonly ProjectResolver $project,

    ) {}

    /**
     * The resolver of the project under this key.
     */
    public static function of(string $key): self
    {
        $selection = new ProjectKeySelection($key);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): Project
    {
        return $this->project->resolve();
    }
}
