<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Keywords\YieldKeyword;
use Override;

/**
 * YIELD with the text the agent reads.
 */
final class YieldNode extends ScriptNode
{
    public function __construct(public readonly string $text, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return YieldKeyword::words();
    }

    #[Override]
    public function summary(): string
    {
        return "\"{$this->text}\"";
    }

    #[Override]
    public function run(ScriptRun $run): iterable
    {
        yield $run->lineOf($this->text);
    }

    #[Override]
    public function validate(ScriptValidation $validation): void {}
}
