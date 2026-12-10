<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Projects;

use App\Deprecated\Projects\Dtos\Support\ProjectKeySelection;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;

/**
 * The project of a key, such as the journal's own project; a key no project has is refused.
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

        private readonly ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private readonly ProjectKeySelection $page,

    ) {}

    /**
     * The resolver of the project of the key.
     */
    public static function withKey(string $key): self
    {
        $selection = new ProjectKeySelection($key);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): Project
    {
        return $this->project->withKey($this->page->key)->resolve();
    }
}
