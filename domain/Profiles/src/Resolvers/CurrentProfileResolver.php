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
 * The profiles in use that the user sees, by key; retired and system profiles are left out.
 *
 * @extends AbstractResolver<Collection<int, Profile>>
 */
final class CurrentProfileResolver extends AbstractResolver
{
    /**
     * @param  ProfileResolver<Collection<int, Profile>>  $profiles
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProfileResolver::LISTED, ProfileResolver::UNRETIRED, ProfileResolver::IN_KEY_ORDER)]
        private readonly ProfileResolver $profiles,

    ) {}

    /**
     * The resolver of every profile in use.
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
