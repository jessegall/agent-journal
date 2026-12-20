<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Language\ScriptNode;

/**
 * The statement a fixture word becomes.
 */
final class ShoutNode extends ScriptNode
{
    public function __construct(public readonly string $text, public readonly int $line) {}

    public function keyword(): string
    {
        return Keyword::of(ShoutKeyword::class)->words;
    }

    public function summary(): Option
    {
        return new Some($this->text);
    }

    public function run(ScriptRun $run): iterable
    {
        yield $run->lineOf($this->text);
    }

    public function validateWith(ScriptValidation $validation): void {}
}
