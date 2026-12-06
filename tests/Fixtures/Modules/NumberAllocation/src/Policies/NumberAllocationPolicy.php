<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation\Policies;

use App\Access\Contracts\Policy;
use Tests\Fixtures\Modules\NumberAllocation\Models\NumberedGroup;

/**
 * Who may run the groups commands: every granted actor, so the grants decide.
 */
final readonly class NumberAllocationPolicy implements Policy
{
    public static function model(): string
    {
        return NumberedGroup::class;
    }
}
