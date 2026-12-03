<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Scripts\CompileContext;
use App\Scripts\Dtos\FlowShape;
use App\Scripts\Data\Instruction;
use App\Scripts\Dtos\ParsedStatement;
use App\Scripts\Dtos\RunContext;
use App\States\Engine\Dtos\StepOutcome;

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
