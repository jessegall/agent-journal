<?php

declare(strict_types=1);

namespace Domain\Problems\Policies;

use App\Access\Contracts\OwnerPolicy;
use Domain\Problems\Models\Problem;

/**
 * Who may read and act on problems: only the owner holds the accesses, so the grants decide.
 */
final readonly class ProblemPolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return Problem::class;
    }
}
