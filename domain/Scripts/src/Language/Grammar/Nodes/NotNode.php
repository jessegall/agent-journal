<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * NOT before a condition.
 */
final readonly class NotNode implements ConditionNode
{
    public function __construct(public ConditionNode $condition) {}

    #[Override]
    public function holds(ScriptEvaluation $evaluation): bool
    {
        return ! $this->condition->holds($evaluation);
    }

    #[Override]
    public function validate(ScriptValidator $validator): void
    {
        $this->condition->validate($validator);
    }
}
