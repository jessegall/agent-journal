<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Profiles\Contracts;

use App\Deprecated\Sessions\Data\ProfileRuleGroupResult;
use App\Deprecated\Sessions\Support\StartProfileKey;

/**
 * The rules a profile works under, in the groups that hold them; a domain that keeps rules answers it, and without one
 * the answer says the rules were not read.
 *
 * @deprecated
 */
interface ProfileRuleSource
{
    /**
     * The rules the profile adds, grouped as the agent is given them.
     */
    public function of(StartProfileKey $profile): ProfileRuleGroupResult;
}
