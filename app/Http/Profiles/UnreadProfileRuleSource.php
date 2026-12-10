<?php

declare(strict_types=1);

namespace App\Http\Profiles;

use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Sessions\Data\ProfileRuleGroupResult;
use App\Sessions\Support\StartProfileKey;

/**
 * The profile rules while no domain keeps rules: they were not read.
 *
 * @deprecated
 */
final readonly class UnreadProfileRuleSource implements ProfileRuleSource
{
    public function of(StartProfileKey $profile): ProfileRuleGroupResult
    {
        return ProfileRuleGroupResult::unread();
    }
}
