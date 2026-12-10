<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Profiles;

use App\Deprecated\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Deprecated\Sessions\Data\ProfileRuleGroupResult;
use App\Deprecated\Sessions\Support\StartProfileKey;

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
