<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Dtos\Support\ExportSelection;
use App\Projects\Models\ProjectFolder;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The folder of an export, whichever project holds it; none while no project holds the export.
 *
 * @extends AbstractResolver<Option<ProjectFolder>>
 */
final class ExportFolderResolver extends AbstractResolver
{
    /**
     * @param  ProjectFolderResolver<Option<ProjectFolder>>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProjectFolderResolver::OF_EXPORT)]
        private readonly ProjectFolderResolver $folder,

    ) {}

    /**
     * The resolver of the export's folder.
     */
    public static function of(string $export): self
    {
        $selection = new ExportSelection($export);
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
