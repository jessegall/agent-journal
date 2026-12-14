<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Keywords\GlobalScopeKeyword;
use Override;

/**
 * GLOBAL SCOPE with the scope every handler of the script runs in, unless it names its own.
 */
final class GlobalScopeNode extends ScriptNode
{
    public function __construct(public readonly string $scope, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return GlobalScopeKeyword::words();
    }

    #[Override]
    public function summary(): string
    {
        return $this->scope;
    }

    #[Override]
    public function run(ScriptRun $run): iterable
    {
        return [];
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void {}
}
