<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptCondition;

/**
 * @deprecated
 */
interface ScriptExecution
{
    /**
     * Runs the named command the script calls for.
     */
    public function run(NamedCommand $command): StepOutcome;

    /**
     * Evaluates the condition the script requires, and stops the run when it does not hold.
     */
    public function requireCondition(ScriptCondition $condition): StepOutcome;

    /**
     * Evaluates the condition so the script takes one of its branches.
     */
    public function branch(ScriptCondition $condition): StepOutcome;

    /**
     * Hands the run to the actor with the guidance, and waits for it to go on.
     */
    public function yieldToActor(string $guidance): StepOutcome;
}
