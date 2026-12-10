<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Skills;

use App\Deprecated\Sessions\Contracts\ProfileSettingsReader;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Skills\Data\SkillAvailability;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Resolvers\Skills\DisabledSkillKeysResolver;

/**
 * What a profile's sessions may be given now: the skills switched off for the whole journal, and the profile's own
 * access to each skill; a session without a profile has no access of its own.
 *
 * @extends AbstractResolver<SkillAvailability>
 *
 * @deprecated
 */
#[Scoped]
final class SkillAvailabilityResolver extends AbstractResolver
{
    private function __construct(
        private readonly StartProfileKey|null $key,
        private readonly ProfileSettingsReader $profiles,
    ) {}

    /**
     * The availability for a session on the profile, or on none.
     */
    public static function forProfile(StartProfileKey|null $key): self
    {
        return self::construct(key: $key);
    }

    protected function resolveValue(): SkillAvailability
    {
        $disabledKeys = DisabledSkillKeysResolver::all()->resolve();
        $accesses = $this->key === null ? [] : $this->profiles->skillAccesses($this->key);

        return SkillAvailability::of($disabledKeys, $accesses);
    }
}
