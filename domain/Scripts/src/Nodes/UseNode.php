<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Keywords\UseKeyword;
use Override;

/**
 * USE with the group whose names it makes known by their last part, such as Journal.Inboxes.Events.
 */
final class UseNode extends ScriptNode
{
    public function __construct(public readonly string $group, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return UseKeyword::words();
    }

    #[Override]
    public function summary(): string
    {
        return $this->group;
    }

    #[Override]
    public function run(ScriptRun $run): iterable
    {
        return [];
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void {}
}
