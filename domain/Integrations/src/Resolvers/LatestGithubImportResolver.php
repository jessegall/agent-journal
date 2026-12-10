<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Dtos\Support\ActorSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Integrations\Models\GithubImport;
use PhpOption\Option;

/**
 * The owner's newest GitHub import; none before the first.
 *
 * @extends AbstractResolver<Option<GithubImport>>
 *
 * @deprecated
 */
final class LatestGithubImportResolver extends AbstractResolver
{
    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly GithubImportResolver $import,

        // ----------[ Dependencies ]----------

        private readonly ActorSelection $page,

    ) {}

    /**
     * The resolver of the owner's newest import.
     */
    public static function of(ActorReference $owner): self
    {
        $selection = new ActorSelection($owner);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<GithubImport>
     */
    protected function resolveValue(): Option
    {
        return $this->import->ownedBy($this->page->actor)->newestFirst()->resolve();
    }
}
