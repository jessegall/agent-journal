<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * REQUIRE with the condition that must hold, and the condition as it was written: when it does not hold, the hook is
 * refused.
 */
final readonly class RequireNode implements StatementNode
{
    public function __construct(
        public ConditionNode $condition,
        public string $conditionText,
        public SourcePosition $position,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return 'REQUIRE';
    }

    #[Override]
    public function summary(): string
    {
        return $this->conditionText;
    }

    #[Override]
    public function run(ScriptEvaluation $evaluation): iterable
    {
        if (! $this->condition->holds($evaluation)) {
            yield $evaluation->refusalOf($this->conditionText);
        }
    }

    #[Override]
    public function validate(ScriptValidator $validator): void
    {
        $this->condition->validate($validator);
    }
}
