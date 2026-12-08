<?php

declare(strict_types=1);

namespace App\Http\Resolvers;

use App\Projects\Dtos\Support\FolderKeySelection;
use App\Projects\Models\Project;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Resolvers\Projects\ProjectResolver;

/**
 * The project whose linked folder holds the key of this digest, with that folder; none when no folder holds it.
 *
 * @extends AbstractResolver<Option<Project>>
 */
final class LinkedFolderProjectResolver extends AbstractResolver
{
    /**
     * @param  ProjectResolver<Option<Project>>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('linkedFolder'), Scoped(ProjectResolver::HOLDING_LINKED_FOLDER_KEY, 'digest')]
        private readonly ProjectResolver $project,

    ) {}

    /**
     * The resolver of the project whose folder holds the key of this digest.
     */
    public static function withKeyDigest(string $digest): self
    {
        $selection = new FolderKeySelection($digest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Project>
     */
    protected function resolveValue(): Option
    {
        return $this->project->resolve();
    }
}
