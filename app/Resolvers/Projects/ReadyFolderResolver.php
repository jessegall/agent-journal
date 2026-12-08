<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Dtos\Support\ProjectSelection;
use App\Projects\Models\ProjectFolder;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The project's folder an agent may read now: verified and ready; none while it prepares, failed or was removed.
 *
 * @extends AbstractResolver<Option<ProjectFolder>>
 */
final class ReadyFolderResolver extends AbstractResolver
{
    /**
     * @param  ProjectFolderResolver<Option<ProjectFolder>>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProjectFolderResolver::FOR_PROJECT), Scoped(ProjectFolderResolver::READY)]
        private readonly ProjectFolderResolver $folder,

    ) {}

    /**
     * The resolver of the project's ready folder.
     */
    public static function of(string $projectId): self
    {
        $selection = new ProjectSelection($projectId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProjectFolder>
     */
    protected function resolveValue(): Option
    {
        return $this->folder->resolve();
    }
}
