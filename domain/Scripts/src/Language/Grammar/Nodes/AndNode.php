<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;

/**
 * Conditions joined with AND: true when each holds.
 */
final readonly class AndNode extends ConditionGroupNode
{
    public function holds(ScriptEvaluation $evaluation): bool
    {
        return array_all($this->conditions, static fn (ConditionNode $node): bool => $node->holds($evaluation));
    }
}
