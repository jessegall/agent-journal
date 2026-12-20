<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\SetKeyword;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\ScriptNode;
use Domain\Scripts\Runs\StoreWrite;
use Generator;
use Override;

/**
 * SET, which gives a store of the script a new value.
 */
final class SetNode extends ScriptNode
{
    public function __construct(
        public readonly string $name,
        public readonly OperandNode $value,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(SetKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->name);
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $value = $this->value->valueIn($run);

        $run->setStore($this->name, $value);

        yield new StoreWrite($this->name, $value);
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->value->validateWith($validation);

        $validation->refuseBeforeCommand($this->line, Keyword::of(SetKeyword::class)->words);

        $validation->setStore($this->name, $this->line, $this->value->typeIn($validation));
    }
}
