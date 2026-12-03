<?php

declare(strict_types=1);

namespace App\Skills;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\Profile;
use App\Skills\Data\SkillAvailability;
use App\Skills\Models\DisabledSkill;
use App\Skills\Models\ProfileSkill;

/**
 * Reads what a profile's sessions may be given now: the skills switched off for the whole journal, and the profile's
 * own access to each skill.
 */
final readonly class SkillAvailabilityResolver
{
    public function forProfile(ProfileKey $key): SkillAvailability
    {
        $disabledKeys = DisabledSkill::resolveKeys();
        $accesses = ProfileSkill::resolveAccessesOf(Profile::findByKey($key)->id);

        return SkillAvailability::of(
            $disabledKeys,
            $accesses,
        );
    }
}
