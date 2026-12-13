<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;

/**
 * A condition of a script.
 */
interface ConditionNode
{
    /**
     * Whether the condition holds for what the script reads.
     */
    public function holds(ScriptRun $run): bool;

    /**
     * Hands the validator what the condition names.
     */
    public function validate(ScriptValidation $validation): void;
}
