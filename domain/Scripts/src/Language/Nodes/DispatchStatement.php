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
    public function __construct(public string $command, public array $arguments) {}

    /**
     * Gives the command as the agent, or a line saying why it could not be built.
     */
    public function run(ScriptRun $run): iterable
    {
        $values = array_map(static fn (Operand $operand): mixed => $operand->valueIn($run->objects), $this->arguments);

        try {
            $this->assertRunnable();

            yield $run->commandOf($this->command, $values);
        } catch (Throwable $failure) {
            yield new ContextLine("The script could not dispatch {$this->command}: {$failure->getMessage()}");
        }
    }

    /**
     * Refuses a command name that is no command.
     *
     * @phpstan-assert class-string<Command> $this->command
     */
    public function assertRunnable(): void
    {
        if (! Reflector::extendsType($this->command, Command::class)) {
            throw ScriptSyntaxError::at(0, "No command {$this->command} exists.");
        }
    }

    public function operands(): array
    {
        return array_values($this->arguments);
    }
}
