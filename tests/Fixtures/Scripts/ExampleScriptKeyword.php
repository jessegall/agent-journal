<?php

declare(strict_types=1);

namespace Tests\Fixtures\Scripts;

use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Enums\ScriptEffect;
use App\Scripts\CompileContext;
use App\Scripts\Contracts\ScriptStatement;
use App\Scripts\Data\Instruction;
use App\Scripts\Data\TextOperand;
use App\Scripts\Dtos\FlowShape;
use App\Scripts\Dtos\ParsedStatement;
use App\Scripts\Dtos\RunContext;
use App\Scripts\Dtos\ScriptKeywordDefinition;
use App\Scripts\Exceptions\ScriptSyntaxError;
use App\Shell\Enums\SyntaxForm;
use App\States\Engine\Dtos\StepOutcome;

final readonly class ExampleScriptKeyword implements ScriptStatement
{
    public static function definition(): ScriptKeywordDefinition
    {
        return ScriptKeywordDefinition::statement(
            'NOTE',
            SyntaxForm::Text,
            self::class,
            'Retain text in this run.',
            [ScriptEffect::RunEvidence],
        );
    }

    public function compile(ParsedStatement $statement, CompileContext $context): Instruction
    {
        $operand = $statement->operand;

        if (! $operand instanceof TextOperand) {
            throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $statement->source, 'Expected text.');
        }

        return new Instruction($statement->keyword->token, $statement->source, $operand, [
            'passed' => $context->next,
            'failure' => $context->policy->failure,
        ]);
    }

    public function execute(Instruction $instruction, RunContext $context): StepOutcome
    {
        return StepOutcome::completed('passed', $instruction->text());
    }

    public function flow(): FlowShape
    {
        return FlowShape::action(['passed', 'failure']);
    }
}
