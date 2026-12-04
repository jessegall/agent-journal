<?php

declare(strict_types=1);

namespace App\Setups\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Setups\Models\SetupRun;

/**
 * Only the owner follows the journal's setups.
 */
final readonly class SetupsPolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return SetupRun::class;
    }
}
