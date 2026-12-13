<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use Override;

/**
 * Conditions joined with AND: true when each holds.
 */
final readonly class AndNode extends ConditionGroupNode
{
    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return array_all($this->conditions, static fn (ConditionNode $node): bool => $node->holds($run));
    }
}
