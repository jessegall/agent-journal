<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Keywords;

use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Contracts\ScriptStatement;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Dtos\FlowShape;
use Domain\Scripts\Dtos\ParsedStatement;
use Domain\Scripts\Dtos\RunContext;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Enums\SyntaxForm;
use Domain\Scripts\Support\CompileContext;

/**
 * @deprecated
 */
final readonly class RequireKeyword implements ScriptStatement
{
    public static function definition(): ScriptKeywordDefinition
    {
        return ScriptKeywordDefinition::statement(
            'REQUIRE',
            SyntaxForm::Expression,
            self::class,
            'Continue when a condition holds.',
        );
    }

    public function compile(ParsedStatement $statement, CompileContext $context): Instruction
    {
        return $context->requirement($statement);
    }

    public function execute(Instruction $instruction, RunContext $context): StepOutcome
    {
        return $context->execution->requireCondition($instruction->condition());
    }

    public function flow(): FlowShape
    {
        return FlowShape::action(['passed', 'failure']);
    }
}
