<?php

declare(strict_types=1);

namespace App\Skills;

use App\Models\Profiles\Profile;
use App\Models\Skills\DisabledSkill;
use App\Models\Skills\ProfileSkill;
use App\Skills\Values\SkillAvailability;
use App\Values\ProfileKey;

/**
 * Reads what a profile's sessions may be given now: the skills switched off for the whole journal, and the profile's
 * own access to each skill.
 */
final readonly class SkillAvailabilities
{
    public function forProfile(ProfileKey $key): SkillAvailability
    {
        return SkillAvailability::of(
            DisabledSkill::resolveKeys(),
            ProfileSkill::resolveAccessesOf(Profile::findByKey($key)->id),
        );
    }
}
