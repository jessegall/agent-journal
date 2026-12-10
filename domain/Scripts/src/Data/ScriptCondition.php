<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Dtos\ObjectRead;

/**
 * @deprecated
 */
abstract class ScriptCondition extends ScriptOperand
{
    /**
     * The field reads that the checker and profile grants must allow.
     *
     * @return iterable<BooleanOperand>
     */
    abstract public function reads(): iterable;

    /**
     * @param  callable(BooleanOperand): ObjectRead  $read
     */
    abstract public function evaluate(callable $read): ObjectRead;

    /**
     * @param  callable(BooleanOperand): ObjectRead  $read
     */
    public function requirementOutcome(callable $read): StepOutcome
    {
        $result = $this->evaluate($read);

        if ($result->unread !== null) {
            return $result->unread;
        }

        if ($result->value === true) {
            return StepOutcome::completed('passed');
        }

        return StepOutcome::failed("REQUIRE {$this->label()} does not hold.");
    }

    /**
     * @param  callable(BooleanOperand): ObjectRead  $read
     */
    public function branch(callable $read): StepOutcome
    {
        $result = $this->evaluate($read);

        return $result->unread ?? StepOutcome::completed($result->value === true ? 'true' : 'false');
    }
}
