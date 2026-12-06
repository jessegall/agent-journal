<?php

declare(strict_types=1);

namespace Tests\Fixtures\Scripts;

use App\Shell\Enums\SyntaxForm;
use App\Profiles\Enums\ScriptEffect;
use App\Scripts\CompileContext;
use App\Scripts\Contracts\ScriptStatement;
use App\Scripts\Dtos\FlowShape;
use App\Scripts\Data\Instruction;
use App\Scripts\Dtos\ParsedStatement;
use App\Scripts\Dtos\RunContext;
use App\Scripts\Dtos\ScriptKeywordDefinition;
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
        return new Instruction($statement->keyword->token, $statement->source, $statement->operand, [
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
