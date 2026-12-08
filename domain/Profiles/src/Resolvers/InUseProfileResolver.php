<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Profiles\Dtos\Support\ProfileKeySelection;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\Scopes\ProfileScope;
use PhpOption\Option;

/**
 * Whether a profile of this key is in use, not retired.
 *
 * @extends AbstractResolver<bool>
 */
final class InUseProfileResolver extends AbstractResolver
{
    /**
     * @param  ProfileResolver<Option<Profile>>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(new ProfileScope(), ProfileResolver::UNRETIRED)]
        private readonly ProfileResolver $profile,

    ) {}

    /**
     * The resolver of whether the profile of this key is in use.
     */
    public static function withKey(StartProfileKey $key): self
    {
        $selection = new ProfileKeySelection($key);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): bool
    {
        return $this->profile->exists();
    }
}
