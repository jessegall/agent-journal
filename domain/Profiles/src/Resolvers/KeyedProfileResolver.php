<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Profiles\Dtos\Support\ProfileKeySelection;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\Scopes\ProfileScope;

/**
 * The profile of this key; an unknown key is refused as a missing profile.
 *
 * @extends AbstractResolver<Profile>
 */
final class KeyedProfileResolver extends AbstractResolver
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new ProfileScope())]
        private readonly ProfileResolver $profile,

    ) {}

    /**
     * The resolver of the profile of this key.
     */
    public static function withKey(StartProfileKey $key): self
    {
        $selection = new ProfileKeySelection($key);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): Profile
    {
        return $this->profile->resolve();
    }
}
