<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Override;

/**
 * NOT before a condition.
 */
final readonly class NotNode implements ConditionNode
{
    public function __construct(public ConditionNode $condition) {}

    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return ! $this->condition->holds($run);
    }

    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        $this->condition->validate($validation);
    }
}
