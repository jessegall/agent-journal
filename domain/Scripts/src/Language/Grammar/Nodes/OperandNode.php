<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use Override;

/**
 * A value in a condition or among the values of a command; alone in a condition it holds when its value is truthy.
 */
abstract readonly class OperandNode implements ConditionNode, Node
{
    /**
     * The operand's value for what the script reads.
     */
    abstract public function valueIn(ScriptRun $run): mixed;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function holds(ScriptRun $run): bool
    {
        return (bool) $this->valueIn($run);
    }
}
