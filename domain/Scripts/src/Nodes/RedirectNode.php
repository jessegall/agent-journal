<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Closure;
use Domain\Scripts\Keywords\RedirectKeyword;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Generator;
use Override;

/**
 * REDIRECT with the name of a page a domain lets scripts open and its value: the page the user has open goes there.
 */
final class RedirectNode extends ScriptNode
{
    public function __construct(
        public readonly string $page,
        public readonly OperandNode $value,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return RedirectKeyword::words();
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->page);
    }

    #[Override]
    public function withFullNames(Closure $expandName): self
    {
        return new self($expandName($this->page), $this->value, $this->line);
    }

    #[Override]
    public function uses(): array
    {
        return [
            $this->type,
            $this->page,
        ];
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $value = $this->value->valueIn($run);

        yield from $run->pageOf($this->page, $value);
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->value->validateWith($validation);

        $valueType = $this->value->typeIn($validation);

        $validation->page($this->page, $this->line, $valueType);

        $validation->requireActorTypes(new RedirectKeyword()->recipients(), RedirectKeyword::words(), $this->line);
    }
}
