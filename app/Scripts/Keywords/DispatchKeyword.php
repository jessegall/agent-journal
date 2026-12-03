<?php

declare(strict_types=1);

namespace App\Scripts\Keywords;

use App\Profiles\Enums\DiagnosticCode;
use App\Scripts\CompileContext;
use App\Scripts\Contracts\ScriptStatement;
use App\Scripts\Data\Instruction;
use App\Scripts\Dtos\FlowShape;
use App\Scripts\Dtos\ParsedStatement;
use App\Scripts\Dtos\RunContext;
use App\Scripts\Dtos\ScriptKeywordDefinition;
use App\Scripts\Exceptions\ScriptSyntaxError;
use App\Shell\Enums\SyntaxForm;
use App\States\Engine\Dtos\StepOutcome;

final readonly class DispatchKeyword implements ScriptStatement
{
    public static function definition(): ScriptKeywordDefinition
    {
        return ScriptKeywordDefinition::statement(
            'DISPATCH', SyntaxForm::Dispatch, self::class, 'Dispatch an application command.',
        );
    }

    public function compile(ParsedStatement $statement, CompileContext $context): Instruction
    {
        throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $statement->source, 'Expected a typed trigger.');
    }

    public function execute(Instruction $instruction, RunContext $context): StepOutcome
    {
        throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $instruction->source, 'Expected a state hook or event.');
    }

    public function flow(): FlowShape
    {
        return FlowShape::action(['passed']);
    }
}
