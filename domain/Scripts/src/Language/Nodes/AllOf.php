<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * Conditions joined with AND: true when each holds.
 */
final readonly class AllOf extends ConditionGroup
{
    public function holds(array $objects): bool
    {
        foreach ($this->conditions as $condition) {
            if (! $condition->holds($objects)) {
                return false;
            }
        }

        return true;
    }
}
