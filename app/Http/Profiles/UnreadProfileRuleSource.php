<?php

declare(strict_types=1);

namespace App\Http\Profiles;

use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Sessions\Support\StartProfileKey;
use App\Sessions\Data\ProfileRuleGroupResult;

/**
 * The profile rules while no domain keeps rules: they were not read.
 */
final readonly class UnreadProfileRuleSource implements ProfileRuleSource
{
    public function of(StartProfileKey $profile): ProfileRuleGroupResult
    {
        return ProfileRuleGroupResult::unread();
    }
}
