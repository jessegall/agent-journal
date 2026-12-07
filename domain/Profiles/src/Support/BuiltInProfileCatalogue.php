<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Sessions\Data\ProfileBase;
use App\Sessions\Support\StartProfileKey;

/**
 * The journal's own profiles, one per type of agent: every start without a profile of its own is pinned to its
 * type's, and their authorization is the built-in one of that type.
 */
final class BuiltInProfileCatalogue
{
    /**
     * Each built-in profile, proposed as it starts: its base's key, label and model, and nothing overridden.
     *
     * @return list<ProposedProfile>
     */
    public static function proposed(): array
    {
        return array_map(self::profile(...), ProfileBase::every());
    }

    public static function keyFor(ProfileBase $base): StartProfileKey
    {
        return $base->key;
    }

    private static function profile(ProfileBase $base): ProposedProfile
    {
        $profileKey = $base->key;

        return new ProposedProfile(
            $profileKey,
            $base->label,
            $base,
            '',
            $base->tier,
            null,
            null,
            PolicyOverride::none(),
            [],
            description: $base->description,
        );
    }
}
