<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\DispatchKeyword;
use Domain\Scripts\Language\Grammar\Nodes\ArgumentNode;
use Domain\Scripts\Language\ScriptNode;
use Generator;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * DISPATCH with the name of a command a domain lets scripts run, and its values: named, or one without a name.
 */
final class DispatchNode extends ScriptNode
{
    /**
     * @param  string  $command
     * @param  list<ArgumentNode>  $arguments
     * @param  int  $line
     */
    public function __construct(
        public readonly string $command,
        #[DataCollectionOf(ArgumentNode::class)]
        public readonly array $arguments,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(DispatchKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->command);
    }

    #[Override]
    public function withFullNames(Closure $expandName): self
    {
        return new self($expandName($this->command), $this->arguments, $this->line);
    }

    #[Override]
    public function uses(): array
    {
        return [$this->type, $this->command];
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $values = [];

        foreach ($this->arguments as $argument) {
            $values[$argument->name] = $argument->value->valueIn($run);
        }

        yield $run->commandOf($this->command, $values);
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $validation->refuseBeforeCommand($this->line, Keyword::of(DispatchKeyword::class)->words);

        $valueTypes = [];

        foreach ($this->arguments as $argument) {
            $argument->value->validateWith($validation);

            $valueTypes[$argument->name] = $argument->value->typeIn($validation);
        }

        $validation->command($this->command, $valueTypes, $this->line);
    }
}
