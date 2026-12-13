<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Override;

/**
 * Two operands compared with == or !=.
 */
final readonly class ComparisonNode implements ConditionNode
{
    public function __construct(public OperandNode $left, public bool $expectsEqual, public OperandNode $right) {}

    #[Override]
    public function holds(ScriptRun $run): bool
    {
        $isSame = $this->left->valueIn($run) === $this->right->valueIn($run);

        return $this->expectsEqual === $isSame;
    }

    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        $this->left->validate($validation);
        $this->right->validate($validation);
    }
}
