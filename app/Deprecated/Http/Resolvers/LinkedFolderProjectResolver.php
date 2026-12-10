<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers;

use App\Deprecated\Projects\Dtos\Support\FolderKeySelection;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;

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

        #[Optional, Load('linkedFolder')]
        private readonly ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private readonly FolderKeySelection $page,

    ) {}

    /**
     * The resolver of the project whose folder holds the key of this digest.
     */
    public static function withKeyDigest(string $digest): self
    {
        $selection = new FolderKeySelection($digest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Project>
     */
    protected function resolveValue(): Option
    {
        return $this->project->holdingLinkedFolderKey($this->page->digest)->resolve();
    }
}
