<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;

/**
 * The statement a fixture word becomes.
 */
final class ShoutNode extends ScriptNode
{
    public function __construct(public readonly string $text, public readonly int $line) {}

    public function keyword(): string
    {
        return ShoutKeyword::words();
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
