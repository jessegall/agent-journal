<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Dtos\Support\ProjectSelection;
use App\Projects\Models\ProjectFolder;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * The project's folder; a project made otherwise has none, and asking for it fails.
 *
 * @extends AbstractResolver<ProjectFolder>
 */
final class AttachedFolderResolver extends AbstractResolver
{
    /**
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(ProjectFolderResolver::FOR_PROJECT)]
        private readonly ProjectFolderResolver $folder,

    ) {}

    /**
     * The resolver of the project's folder.
     */
    public static function of(string $projectId): self
    {
        $selection = new ProjectSelection($projectId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): ProjectFolder
    {
        return $this->folder->resolve();
    }
}
