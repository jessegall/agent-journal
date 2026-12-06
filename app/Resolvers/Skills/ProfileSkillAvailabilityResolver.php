<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Skills\Data\SkillAvailability;
use App\Skills\Models\DisabledSkill;
use App\Skills\Models\ProfileSkill;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\RecordResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What a profile's sessions may be given now: the skills switched off for the whole journal, and the profile's own
 * access to each skill.
 *
 * @extends AbstractResolver<SkillAvailability>
 */
#[Scoped]
final class ProfileSkillAvailabilityResolver extends AbstractResolver
{
    /**
     * @param  ProfileResolver<Profile> & RecordResolver<Profile>  $profileResolver
     */
    private function __construct(
        #[Resolver(factory: self::profileResolverOf(...))]
        private readonly ProfileResolver&RecordResolver $profileResolver,
    ) {}

    public static function forProfile(ProfileKey $key): self
    {
        return self::construct(key: $key);
    }

    protected function resolveValue(): SkillAvailability
    {
        $disabledKeys = DisabledSkill::resolveKeys();
        $profile = $this->profileResolver->resolve();
        $accesses = ProfileSkill::resolveAccessesOf($profile->id);

        return SkillAvailability::of($disabledKeys, $accesses);
    }

    /**
     * @return ProfileResolver<Profile> & RecordResolver<Profile>
     */
    private static function profileResolverOf(ProfileKey $key): ProfileResolver&RecordResolver
    {
        return ProfileResolver::withScope(new ProfileKeyScope($key))->one();
    }
}
