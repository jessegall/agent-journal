<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;

/**
 * Conditions joined with OR: true when one holds.
 */
final readonly class OrNode extends ConditionGroupNode
{
    public function holds(ScriptEvaluation $evaluation): bool
    {
        return array_any($this->conditions, static fn (ConditionNode $node): bool => $node->holds($evaluation));
    }
}
