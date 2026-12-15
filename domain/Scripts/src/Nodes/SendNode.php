<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Keywords\SendKeyword;
use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\ScriptText;
use Generator;
use Override;

/**
 * SEND with the text the actor gets.
 */
final class SendNode extends ScriptNode
{
    public function __construct(public readonly OperandNode $value, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return SendKeyword::words();
    }

    #[Override]
    public function summary(): string
    {
        if (! $this->value instanceof LiteralNode) {
            return '';
        }

        return "\"{$this->value->value}\"";
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $text = new ScriptText($this->value)->in($run);

        yield $run->send($text);
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        new ScriptText($this->value)->validate($validation, $this->line);
    }
}
