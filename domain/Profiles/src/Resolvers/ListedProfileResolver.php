<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Collection;

/**
 * The profiles the user sees, current and retired, by key, as many as a list shows, with their skill access.
 *
 * @extends AbstractResolver<Collection<int, Profile>>
 *
 * @deprecated
 */
final class ListedProfileResolver extends AbstractResolver
{
    /**
     * @param  ProfileResolver<Collection<int, Profile>>  $profiles
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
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
        return $this->profiles->listPage()->resolve();
    }
}
