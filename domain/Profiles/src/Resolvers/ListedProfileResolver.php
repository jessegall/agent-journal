<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Collection;

/**
 * The profiles the user sees, current and retired, by key, as many as a list shows, with their skill access.
 *
 * @extends AbstractResolver<Collection<int, Profile>>
 */
final class ListedProfileResolver extends AbstractResolver
{
    /**
     * @param  ProfileResolver<Collection<int, Profile>>  $profiles
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProfileResolver::LIST_PAGE)]
        private readonly ProfileResolver $profiles,

    ) {}

    /**
     * The resolver of the listed profiles.
     */
    public static function all(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return Collection<int, Profile>
     */
    protected function resolveValue(): Collection
    {
        return $this->profiles->resolve();
    }
}
