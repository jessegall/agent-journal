<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Errands;

use App\Assignments\Contracts\AssignedWorkProvider;
use App\Support\Assign\AssigneeIdentity;

/**
 * Counts no errand held by anyone.
 */
final class ErrandWork implements AssignedWorkProvider
{
    public function countFor(AssigneeIdentity $holder): int
    {
        return 0;
    }
}
