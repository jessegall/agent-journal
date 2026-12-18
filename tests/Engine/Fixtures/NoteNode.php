<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Generator;
use Override;

/**
 * A NOTE line of a script: gives its text back as a line.
 */
final class NoteNode extends ScriptNode
{
    public function __construct(public readonly string $text, public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return NoteKeyword::words();
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->text);
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        yield $run->lineOf($this->text);
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void {}
}
