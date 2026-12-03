<?php

declare(strict_types=1);

namespace App\Scripts\Keywords;

use App\Scripts\CompileContext;
use App\Scripts\Contracts\ScriptStatement;
use App\Scripts\Data\FlowShape;
use App\Scripts\Data\Instruction;
use App\Scripts\Data\ParsedStatement;
use App\Scripts\Data\RunContext;
use App\Scripts\Data\ScriptKeywordDefinition;
use App\Shell\Enums\SyntaxForm;
use App\States\Engine\Data\StepOutcome;

final readonly class ConditionalKeyword implements ScriptStatement
{
    public static function definition(): ScriptKeywordDefinition
    {
        return ScriptKeywordDefinition::statement('IF', SyntaxForm::Block, self::class, 'Branch on a boolean member.');
    }

    public function compile(ParsedStatement $statement, CompileContext $context): Instruction
    {
        return $context->branch($statement);
    }

    public function execute(Instruction $instruction, RunContext $context): StepOutcome
    {
        return $context->execution->branch($instruction->condition());
    }

    public function flow(): FlowShape
    {
        return FlowShape::branch(['true', 'false', 'failure']);
    }
}
