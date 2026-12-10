<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * Conditions joined with OR: true when one holds.
 */
final readonly class AnyOf extends ConditionGroup
{
    /**
     * Whether at least one condition holds.
     */
    public function holds(array $objects): bool
    {
        foreach ($this->conditions as $condition) {
            if ($condition->holds($objects)) {
                return true;
            }
        }

        return false;
    }
}
