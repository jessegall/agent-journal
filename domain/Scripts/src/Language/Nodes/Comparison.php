<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * Two operands compared with == or !=.
 */
final readonly class Comparison implements Condition
{
    public function __construct(public Operand $left, public bool $isEqual, public Operand $right) {}

    public function holds(array $objects): bool
    {
        $isSame = $this->left->valueIn($objects) === $this->right->valueIn($objects);

        return $this->isEqual === $isSame;
    }

    public function operands(): array
    {
        return [
            $this->left,
            $this->right,
        ];
    }
}
