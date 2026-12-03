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

final readonly class RunKeyword implements ScriptStatement
{
    public static function definition(): ScriptKeywordDefinition
    {
        return ScriptKeywordDefinition::statement(
            'RUN',
            SyntaxForm::CommandKey,
            self::class,
            'Run one activated command.',
        );
    }

    public function compile(ParsedStatement $statement, CompileContext $context): Instruction
    {
        return $context->command($statement);
    }

    public function execute(Instruction $instruction, RunContext $context): StepOutcome
    {
        return $context->execution->run($instruction->command());
    }

    public function flow(): FlowShape
    {
        return FlowShape::action(['passed', 'failure']);
    }
}
