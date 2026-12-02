<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Profiles\Data\ProfileKey;
use App\Sessions\Contracts\ProfileRules;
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
