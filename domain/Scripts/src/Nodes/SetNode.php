<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Keywords\SetKeyword;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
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
        return SetKeyword::words();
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

        $validation->refuseBeforeCommand($this->line, SetKeyword::words());

        $validation->setStore($this->name, $this->line, $this->value->typeIn($validation));
    }
}
