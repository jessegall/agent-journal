<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Sessions\Contracts\ProfileSettingsReader;
use App\Sessions\Support\StartProfileKey;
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
    private function __construct(
        private readonly StartProfileKey $key,
        private readonly ProfileSettingsReader $profiles,
    ) {}

    public static function forProfile(StartProfileKey $key): self
    {
        return self::construct(key: $key);
    }

    protected function resolveValue(): SkillAvailability
    {
        $disabledKeys = DisabledSkillResolver::keys()->resolve();
        $accesses = $this->profiles->skillAccesses($this->key);

        return SkillAvailability::of($disabledKeys, $accesses);
    }
}
