<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;

/**
 * A condition of a script.
 */
interface ConditionNode
{
    /**
     * Whether the condition holds for what the script reads.
     */
    public function holds(ScriptEvaluation $evaluation): bool;

    /**
     * Hands the validator what the condition names.
     */
    public function validate(ScriptValidator $validator): void;
}
