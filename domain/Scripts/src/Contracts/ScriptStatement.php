<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Dtos\FlowShape;
use Domain\Scripts\Dtos\ParsedStatement;
use Domain\Scripts\Dtos\RunContext;
use Domain\Scripts\Support\CompileContext;

/**
 * @deprecated
 */
interface ScriptStatement
{
    /**
     * The parsed statement compiled into the instruction a run follows.
     */
    public function compile(ParsedStatement $statement, CompileContext $context): Instruction;

    /**
     * Carries out the compiled instruction in the run.
     */
    public function execute(Instruction $instruction, RunContext $context): StepOutcome;

    /**
     * How the statement moves a run on: to the next step, to a branch, or to the end.
     */
    public function flow(): FlowShape;
}
