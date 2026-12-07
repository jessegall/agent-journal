<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Keywords;

use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Support\CompileContext;
use Domain\Scripts\Contracts\ScriptStatement;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Dtos\FlowShape;
use Domain\Scripts\Dtos\ParsedStatement;
use Domain\Scripts\Dtos\RunContext;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Exceptions\ScriptSyntaxError;
use App\Shell\Enums\SyntaxForm;
use App\States\Engine\Dtos\StepOutcome;

final readonly class DispatchKeyword implements ScriptStatement
{
    public static function definition(): ScriptKeywordDefinition
    {
        return ScriptKeywordDefinition::statement(
            'DISPATCH',
            SyntaxForm::Dispatch,
            self::class,
            'Dispatch an application command.',
        );
    }

    public function compile(ParsedStatement $statement, CompileContext $context): Instruction
    {
        return $context->dispatch($statement);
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
