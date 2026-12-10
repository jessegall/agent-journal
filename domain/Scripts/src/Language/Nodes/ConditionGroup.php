<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * Conditions joined together, with AND or OR.
 */
abstract readonly class ConditionGroup implements Condition
{
    /**
     * @param  list<Condition>  $conditions
     */
    public function __construct(public array $conditions) {}

    public function operands(): array
    {
        $operands = array_map(static fn (Condition $condition): array => $condition->operands(), $this->conditions);

        return array_merge(...$operands);
    }
}
