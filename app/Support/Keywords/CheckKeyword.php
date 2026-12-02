<?php

declare(strict_types=1);

namespace App\Support\Keywords;

use App\CommandRules\Enums\SyntaxForm;
use App\Engine\Data\StepOutcome;
use App\Scripts\CompileContext;
use App\Scripts\Contracts\ScriptStatement;
use App\Scripts\Data\FlowShape;
use App\Scripts\Data\Instruction;
use App\Scripts\Data\ParsedStatement;
use App\Scripts\Data\RunContext;
use App\Scripts\Data\ScriptKeywordDefinition;

final readonly class CheckKeyword implements ScriptStatement
{
    public static function definition(): ScriptKeywordDefinition
    {
        return ScriptKeywordDefinition::statement(
            'CHECK',
            SyntaxForm::Expression,
            self::class,
            'Require a true member.',
        );
    }

    public function compile(ParsedStatement $statement, CompileContext $context): Instruction
    {
        return $context->check($statement);
    }

    public function execute(Instruction $instruction, RunContext $context): StepOutcome
    {
        return $context->execution->check($instruction->condition());
    }

    public function flow(): FlowShape
    {
        return FlowShape::action(['passed', 'failure']);
    }
}
