<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Language\ScriptNode;
use Override;

/**
 * A line that only declares something for the rest of the script: it runs nothing and has nothing to check.
 */
abstract class DeclarationNode extends ScriptNode
{
    #[Override]
    public function run(ScriptRun $run): iterable
    {
        return [];
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void {}
}
