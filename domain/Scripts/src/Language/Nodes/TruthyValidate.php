<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * An operand alone: true when its value is truthy.
 */
final readonly class TruthyValidate implements Condition
{
    public function __construct(public Operand $operand) {}

    /**
     * Whether the operand's value is truthy.
     */
    public function holds(array $objects): bool
    {
        return (bool) $this->operand->valueIn($objects);
    }

    public function operands(): array
    {
        return [
            $this->operand,
        ];
    }
}
