<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * NOT before a condition.
 */
final readonly class Negation implements Condition
{
    public function __construct(public Condition $condition) {}

    /**
     * Whether the condition does not hold.
     */
    public function holds(array $objects): bool
    {
        return ! $this->condition->holds($objects);
    }

    public function operands(): array
    {
        return $this->condition->operands();
    }
}
