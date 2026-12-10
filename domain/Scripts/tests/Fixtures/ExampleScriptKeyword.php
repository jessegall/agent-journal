<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Enums\ScriptEffect;
use Domain\Scripts\Support\CompileContext;
use Domain\Scripts\Contracts\ScriptStatement;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Data\TextOperand;
use Domain\Scripts\Dtos\FlowShape;
use Domain\Scripts\Dtos\ParsedStatement;
use Domain\Scripts\Dtos\RunContext;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Exceptions\ScriptSyntaxError;
use Domain\Scripts\Enums\SyntaxForm;
use App\Deprecated\States\Engine\Dtos\StepOutcome;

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
