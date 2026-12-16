<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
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
