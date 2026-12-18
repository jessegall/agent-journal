<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Override;

/**
 * A value in a condition or among the values of a command; alone in a condition it holds when its value is truthy.
 */
abstract class OperandNode extends ConditionNode implements Node
{
    /**
     * The operand's value for what the script reads.
     */
    abstract public function valueIn(ScriptRun $run): mixed;

    /**
     * The type of the operand's value, as the check before saving reads it; none when it is not known.
     *
     * @param  ScriptValidation  $validation
     * @return Option<ScriptType>
     */
    abstract public function typeIn(ScriptValidation $validation): Option;

    /**
     * The type of each item when the operand is a list whose items have one known type; none otherwise.
     *
     * @param  ScriptValidation  $validation
     * @return Option<ScriptType>
     */
    public function itemTypeIn(ScriptValidation $validation): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function holds(ScriptRun $run): bool
    {
        return (bool) $this->valueIn($run);
    }
}
