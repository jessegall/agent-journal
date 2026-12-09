<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Dtos\Support\ActorSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Integrations\Models\GithubImport;
use PhpOption\Option;

/**
 * The owner's newest GitHub import; none before the first.
 *
 * @extends AbstractResolver<Option<GithubImport>>
 */
final class LatestGithubImportResolver extends AbstractResolver
{
    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(GithubImportResolver::OWNED_BY), Scoped(GithubImportResolver::NEWEST_FIRST)]
        private readonly GithubImportResolver $import,

    ) {}

    /**
     * The resolver of the owner's newest import.
     */
    public static function of(ActorReference $owner): self
    {
        $selection = new ActorSelection($owner);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<GithubImport>
     */
    protected function resolveValue(): Option
    {
        return $this->import->resolve();
    }
}
