<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\SendKeyword;
use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\ScriptNode;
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
        return Keyword::of(SendKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        if ($this->value instanceof LiteralNode) {
            return new Some("\"{$this->value->value}\"");
        }

        return new None();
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
