<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Pages\Profiles\Contracts\ProfileRules;
use App\Profiles\Data\ProfileKey;
use App\Sessions\Data\ProfileRuleGroups;

/**
 * The profile rules while no domain keeps rules: they were not read.
 */
final readonly class UnreadProfileRules implements ProfileRules
{
    public function of(ProfileKey $profile): ProfileRuleGroups
    {
        return ProfileRuleGroups::unread();
    }
}
