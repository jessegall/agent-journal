<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use Spatie\LaravelData\Data;

/**
 * How many tool uses an agent may make after it was shown a message before it must answer it.
 *
 * @deprecated
 */
final class ReplyBudget extends Data
{
    public function __construct(public readonly int $toolUses = 5) {}

    /**
     * How many of the budget's tool uses are left after the ones made, never below none.
     */
    public function leftAfter(int $toolUses): int
    {
        return max(0, $this->toolUses - $toolUses);
    }
}
