<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

use App\Engine\Bus\Command;
use App\Engine\Reflection\Reflector;
use App\Engine\States\ContextLine;
use Domain\Scripts\Language\ScriptRun;
use Domain\Scripts\Language\ScriptSyntaxError;
use Throwable;

/**
 * DISPATCH with the command's class and its named values: the command, as the agent, or a line saying why it could not
 * be built.
 */
final readonly class DispatchStatement implements Statement
{
    /**
     * @param  array<string, Operand>  $arguments
     */
    public function __construct(public string $commandClass, public array $arguments, public int $line) {}

    /**
     * Gives the command, which the agent runs, or a line saying why it could not be built.
     */
    public function run(ScriptRun $run): iterable
    {
        $values = array_map(static fn (Operand $operand): mixed => $operand->valueIn($run->objects), $this->arguments);

        try {
            $this->assertRunnable();

            yield $run->buildCommand($this->commandClass, $values);
        } catch (Throwable $failure) {
            yield new ContextLine("The script could not dispatch {$this->commandClass}: {$failure->getMessage()}");
        }
    }

    /**
     * Refuses a command name that is no command.
     *
     * @phpstan-assert class-string<Command> $this->commandClass
     */
    public function assertRunnable(): void
    {
        if (! Reflector::isStrictSubtype($this->commandClass, Command::class)) {
            throw ScriptSyntaxError::at(0, "No command {$this->commandClass} exists.");
        }
    }

    public function operands(): array
    {
        return array_values($this->arguments);
    }

    public function keyword(): string
    {
        return 'DISPATCH';
    }

    public function summary(): string
    {
        return $this->commandClass;
    }
}
