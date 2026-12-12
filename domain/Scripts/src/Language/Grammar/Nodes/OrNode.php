<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;
use Override;

/**
 * Conditions joined with OR: true when one holds.
 */
final readonly class OrNode extends ConditionGroupNode
{
    #[Override]
    public function holds(ScriptEvaluation $evaluation): bool
    {
        return array_any($this->conditions, static fn (ConditionNode $node): bool => $node->holds($evaluation));
    }
}
