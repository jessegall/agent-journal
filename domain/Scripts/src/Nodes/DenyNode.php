<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\StateResponse;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\DenyKeyword;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\ScriptNode;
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
        return Keyword::of(DenyKeyword::class)->words;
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
        $validation->refuseUnderEvent($this->line, Keyword::of(DenyKeyword::class)->words);

        new ScriptText($this->value)->validate($validation, $this->line);
    }
}
