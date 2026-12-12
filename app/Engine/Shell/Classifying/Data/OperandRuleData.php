<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Data;

use App\Engine\Data\JournalData;

/**
 * How many operands a program takes: its slots, whether the last slot repeats, and the fewest it needs.
 */
final class OperandRuleData extends JournalData
{
    public function __construct(
        public readonly int $slots,
        public readonly bool $isLastRepeating,
        public readonly int $minimum,
    ) {}

    /**
     * Whether one more operand after this many fits.
     */
    public function fitsAnotherAfter(int $count): bool
    {
        $repeats = $this->isLastRepeating && $this->slots > 0;

        return $repeats || $count < $this->slots;
    }

    /**
     * Whether this many operands are too few.
     */
    public function isTooFew(int $count): bool
    {
        return $count < $this->minimum;
    }
}
