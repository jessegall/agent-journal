<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Profiles\ProfileKey;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileKeyScope;
use App\Skills\Data\SkillAvailability;
use App\Support\Resolver\AbstractResolver;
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
    private function __construct(private readonly ProfileKey $key) {}

    public static function forProfile(ProfileKey $key): self
    {
        return self::construct(key: $key);
    }

    protected function resolveValue(): SkillAvailability
    {
        $disabledKeys = DisabledSkillResolver::keys()->resolve();
        $profile = ProfileResolver::withScope(new ProfileKeyScope($this->key))->one()->resolve();
        $accesses = $profile->skillAccessByKey();

        return SkillAvailability::of($disabledKeys, $accesses);
    }
}
