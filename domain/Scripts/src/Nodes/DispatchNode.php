<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Keywords\DispatchKeyword;
use Domain\Scripts\Language\Grammar\Nodes\ArgumentNode;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Override;

/**
 * DISPATCH with the dotted name of a command and its named values.
 */
final class DispatchNode extends ScriptNode
{
    /**
     * @param  list<ArgumentNode>  $arguments
     */
    public function __construct(public readonly string $command, public readonly array $arguments, public readonly int $line) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyword(): string
    {
        return DispatchKeyword::words();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function summary(): string
    {
        return $this->commandClass();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ScriptRun $run): iterable
    {
        $values = [];

        foreach ($this->arguments as $argument) {
            $values[$argument->name] = $argument->value->valueIn($run);
        }

        yield $run->commandOf($this->commandClass(), $values);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        $validation->command($this->commandClass(), $this->line);

        foreach ($this->arguments as $argument) {
            $argument->value->validate($validation);
        }
    }

    /**
     * The class of the command the dotted name names.
     */
    public function commandClass(): string
    {
        return ScriptParser::classOf($this->command);
    }
}
