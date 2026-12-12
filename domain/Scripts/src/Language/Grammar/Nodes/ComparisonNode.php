<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;

/**
 * Two operands compared with == or !=.
 */
final readonly class ComparisonNode implements ConditionNode
{
    public function __construct(public OperandNode $left, public bool $expectsEqual, public OperandNode $right) {}

    public function holds(ScriptEvaluation $evaluation): bool
    {
        $isSame = $this->left->valueIn($evaluation) === $this->right->valueIn($evaluation);

        return $this->expectsEqual === $isSame;
    }

    public function validate(ScriptValidator $validator): void
    {
        $this->left->validate($validator);
        $this->right->validate($validator);
    }
}
