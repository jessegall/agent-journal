<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\VarKeyword;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\ScriptNode;
use Override;

/**
 * VAR, which gives a name a value that never changes, until the end of the block it stands in.
 */
final class VarNode extends ScriptNode
{
    public function __construct(
        public readonly string $name,
        public readonly OperandNode $value,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(VarKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->name);
    }

    #[Override]
    public function run(ScriptRun $run): iterable
    {
        $run->defineName($this->name, $this->value->valueIn($run));

        return [];
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->value->validateWith($validation);
        $validation->validateNewName($this->keyword(), $this->name, $this->line);

        $validation->defineName($this->name, $this->value->typeIn($validation));
    }
}
