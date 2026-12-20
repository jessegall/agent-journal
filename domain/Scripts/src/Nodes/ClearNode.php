<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\ClearKeyword;
use Domain\Scripts\Language\ScriptNode;
use Domain\Scripts\Runs\StoreClear;
use Generator;
use Override;

/**
 * CLEAR, which makes a store of the script start at its first value again: for the actor the block runs for, for an
 * actor store.
 */
final class ClearNode extends ScriptNode
{
    /**
     * @param  string  $store  the words of the store as the script declares it, such as ACTOR STORE
     * @param  string  $name  the name the script calls the store
     * @param  int  $line
     */
    public function __construct(
        public readonly string $store,
        public readonly string $name,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(ClearKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->name);
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $run->clearStore($this->name);

        yield new StoreClear($this->name);
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $validation->refuseBeforeCommand($this->line, Keyword::of(ClearKeyword::class)->words);

        $validation->clearStore($this->store, $this->name, $this->line);
    }
}
