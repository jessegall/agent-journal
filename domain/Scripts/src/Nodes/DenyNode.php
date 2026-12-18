<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use App\Engine\States\StateResponse;
use Domain\Scripts\Keywords\DenyKeyword;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\ScriptText;
use Generator;
use Override;

/**
 * DENY with the words the actor reads: what a hook was about to let happen is refused.
 */
final class DenyNode extends ScriptNode
{
    public function __construct(public readonly OperandNode $value, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return DenyKeyword::words();
    }

    #[Override]
    public function summary(): Option
    {
        return new None();
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $reason = new ScriptText($this->value)->in($run);

        yield StateResponse::deny($reason);
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $validation->refuseUnderEvent($this->line, DenyKeyword::words());

        new ScriptText($this->value)->validate($validation, $this->line);
    }
}
