<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptNode;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Domain\Scripts\Nodes\BlockNode;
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
     * @param  SourcePositionData  $position
     * @param  int  $endLine
     * @param  int  $line
     */
    public function __construct(
        public readonly string $triggerName,
        public readonly Option $trigger,
        public readonly array $statements,
        public readonly SourcePositionData $position,
        public readonly int $endLine,
        public readonly int $line,
    ) {}

    /**
     * ON the trigger as it was written, with the statements it runs.
     *
     * @param  string  $triggerName
     * @param  Option<RegisteredTrigger>  $trigger
     * @param  list<ScriptNode>  $statements
     * @param  SourcePositionData  $position
     * @param  int  $endLine
     * @param  int  $line
     * @return self
     */
    public static function of(
        string $triggerName,
        Option $trigger,
        array $statements,
        SourcePositionData $position,
        int $endLine,
        int $line,
    ): self {
        return new self(
            $triggerName,
            $trigger,
            $statements,
            $position,
            $endLine,
            $line,
        );
    }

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
    public function validateWith(ScriptValidation $validation): void
    {
        foreach ($this->statements as $statement) {
            $statement->validateWith($validation);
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
        return self::of(
            $this->triggerName,
            $trigger,
            $this->statements,
            $this->position,
            $this->endLine,
            $this->line,
        );
    }

    /**
     * The block of the handler in the scope, or none when no known trigger has its name.
     *
     * @param  string  $scope  the full name of the scope
     * @return list<BlockNode>
     */
    public function blocksIn(string $scope): array
    {
        $blocks = $this->trigger->map(fn (RegisteredTrigger $trigger): array => [
            BlockNode::of($scope, $trigger->name(), $this->statements, $this->line),
        ]);

        return $blocks->getOrElse([]);
    }

    /**
     * Whether the handler waits for the source: a type of hook, or the class of an event or a command.
     */
    public function isFor(string|HookType $source): bool
    {
        return $this->trigger->filter(static fn (RegisteredTrigger $found): bool => $found->trigger->source() === $source)->isDefined();
    }
}
