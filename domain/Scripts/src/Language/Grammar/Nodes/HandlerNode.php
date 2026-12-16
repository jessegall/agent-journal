<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptNode;
use Closure;
use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Domain\Scripts\Nodes\BlockNode;
use Generator;
use Override;
use PhpOption\Option;

/**
 * ON a trigger as it was written, the trigger that name stands for, none when no trigger has it, and the statements it runs.
 */
final class HandlerNode extends ScriptNode implements Node
{
    /**
     * @param  string  $triggerName
     * @param  string  $valuesName  the name AS gives the trigger's values in the block
     * @param  Option<RegisteredTrigger>  $trigger
     * @param  list<ScriptNode>  $statements
     * @param  SourcePositionData  $position
     * @param  int  $endLine
     * @param  int  $line
     */
    public function __construct(
        public readonly string $triggerName,
        public readonly string $valuesName,
        public readonly Option $trigger,
        public readonly array $statements,
        public readonly SourcePositionData $position,
        public readonly int $endLine,
        public readonly int $line,
    ) {}

    /**
     * ON the trigger as it was written, AS the name of its values, with the statements it runs.
     *
     * @param  string  $triggerName
     * @param  string  $valuesName
     * @param  Option<RegisteredTrigger>  $trigger
     * @param  list<ScriptNode>  $statements
     * @param  SourcePositionData  $position
     * @param  int  $endLine
     * @param  int  $line
     * @return self
     */
    public static function of(
        string $triggerName,
        string $valuesName,
        Option $trigger,
        array $statements,
        SourcePositionData $position,
        int $endLine,
        int $line,
    ): self {
        return new self(
            $triggerName,
            $valuesName,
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
    public function run(ScriptRun $run): Generator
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
        $validation->validateBlock($this->statements, []);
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
            $this->valuesName,
            $trigger,
            $this->statements,
            $this->position,
            $this->endLine,
            $this->line,
        );
    }

    /**
     * The block of the handler in the scope, its statements naming what they run in full; none when no known trigger
     * has its name.
     *
     * @param  Option<string>  $scope  the full name of the scope; none when the handler names none
     * @param  Closure(string): string  $expandName
     * @return list<BlockNode>
     */
    public function blocksIn(Option $scope, Closure $expandName): array
    {
        $children = array_map(
            static fn (ScriptNode $statement): ScriptNode => $statement->withFullNames($expandName),
            $this->statements,
        );

        $blocks = $this->trigger->map(fn (RegisteredTrigger $trigger): array => [
            BlockNode::of($scope, $trigger->name(), $this->valuesName, $children, $this->line),
        ]);

        return $blocks->getOrElse([]);
    }
}
