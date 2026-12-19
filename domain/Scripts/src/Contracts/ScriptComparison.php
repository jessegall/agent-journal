<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Language\ComparisonSignature;

/**
 * A way to compare two values, such as STARTS WITH.
 */
interface ScriptComparison extends ScriptCondition
{
    /**
     * The types it takes on its left and on its right.
     */
    public function operands(): ComparisonSignature;

    /**
     * Whether the left value compares to the right one this way.
     */
    public function holds(mixed $left, mixed $right): bool;
}
