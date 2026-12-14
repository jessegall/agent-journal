<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptNode;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;
use PhpOption\Option;

/**
 * ON a trigger as it was written, the trigger that name stands for, none when no trigger has it, and the statements it runs.
 */
final class HandlerNode extends ScriptNode implements Node
{
    /**
     * @param  string  $triggerName
     * @param  Option<RegisteredTrigger>  $trigger
     * @param  list<ScriptNode>  $statements
     * @param  SourcePosition  $position
     * @param  int  $endLine
     * @param  int  $line
     */
    public function __construct(
        public readonly string $triggerName,
        public readonly Option $trigger,
        public readonly array $statements,
        public readonly SourcePosition $position,
        public readonly int $endLine,
        public readonly int $line,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyword(): string
    {
        return OnKeyword::words();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function summary(): string
    {
        return $this->triggerName;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ScriptRun $run): iterable
    {
        foreach ($this->statements as $statement) {
            yield from $statement->run($run);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        foreach ($this->statements as $statement) {
            $statement->validate($validation);
        }
    }

    /**
     * The handler with the trigger its name stands for, or none when the script does not know it.
     *
     * @param  Option<RegisteredTrigger>  $trigger
     * @return self
     */
    public function withTrigger(Option $trigger): self
    {
        return new self(
            $this->triggerName,
            $trigger,
            $this->statements,
            $this->position,
            $this->endLine,
            $this->line,
        );
    }

    /**
     * Whether the handler waits for the source: a type of hook, or the class of an event or a command.
     */
    public function isFor(string|HookType $source): bool
    {
        return $this->trigger->filter(static fn (RegisteredTrigger $found): bool => $found->trigger->source() === $source)->isDefined();
    }
}
