<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Scripts\Data\NamedCommand;
use App\Scripts\Data\ScriptCondition;
use App\States\Engine\Dtos\StepOutcome;

interface ScriptExecution
{
    /**
     * Runs the named command the script calls for.
     */
    public function run(NamedCommand $command): StepOutcome;

    /**
     * Evaluates the condition the script requires, and stops the run when it does not hold.
     */
    public function check(ScriptCondition $condition): StepOutcome;

    /**
     * Evaluates the condition so the script takes one of its branches.
     */
    public function branch(ScriptCondition $condition): StepOutcome;

    /**
     * Hands the run to the actor with the guidance, and waits for it to go on.
     */
    public function yieldToActor(string $guidance): StepOutcome;

    /**
     * Keeps the text as evidence of the step the script reached.
     */
    public function recordEvidence(string $text): StepOutcome;
}
