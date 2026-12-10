<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Profiles\Dtos\Support\ProfileKeySelection;
use Domain\Profiles\Models\Profile;

/**
 * The profile of this key; an unknown key is refused as a missing profile.
 *
 * @extends AbstractResolver<Profile>
 *
 * @deprecated
 */
final class KeyedProfileResolver extends AbstractResolver
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private readonly ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private readonly ProfileKeySelection $page,

    ) {}

    /**
     * The resolver of the profile of this key.
     */
    public static function withKey(StartProfileKey $key): self
    {
        $selection = new ProfileKeySelection($key);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): Profile
    {
        return $this->profile->withKey($this->page->profile)->resolve();
    }
}
