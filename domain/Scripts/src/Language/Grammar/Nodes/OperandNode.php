<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;
use Override;

/**
 * A value in a condition or among the values of a command; alone in a condition it holds when its value is truthy.
 */
abstract readonly class OperandNode implements ConditionNode, Node
{
    /**
     * The operand's value for what the script reads.
     */
    abstract public function valueIn(ScriptEvaluation $evaluation): mixed;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function holds(ScriptEvaluation $evaluation): bool
    {
        return (bool) $this->valueIn($evaluation);
    }
}
