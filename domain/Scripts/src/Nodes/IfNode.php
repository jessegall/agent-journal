<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Closure;
use Domain\Scripts\Keywords\IfKeyword;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Generator;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * IF with its condition, its statements, and the statements after ELSE.
 */
final class IfNode extends ScriptNode
{
    /**
     * @param  ConditionNode  $condition
     * @param  string  $conditionText
     * @param  list<ScriptNode>  $children
     * @param  list<ScriptNode>  $otherwise
     * @param  int  $line
     */
    public function __construct(
        public readonly ConditionNode $condition,
        public readonly string $conditionText,
        #[DataCollectionOf(ScriptNode::class)]
        public readonly array $children,
        #[DataCollectionOf(ScriptNode::class)]
        public readonly array $otherwise,
        public readonly int $line,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyword(): string
    {
        return IfKeyword::words();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function summary(): Option
    {
        return new Some($this->conditionText);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withFullNames(Closure $expandName): self
    {
        $children = array_map(
            static fn (ScriptNode $child): ScriptNode => $child->withFullNames($expandName),
            $this->children,
        );

        $otherwise = array_map(
            static fn (ScriptNode $child): ScriptNode => $child->withFullNames($expandName),
            $this->otherwise,
        );

        return new self($this->condition, $this->conditionText, $children, $otherwise, $this->line);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function uses(): array
    {
        $statementUses = array_map(static fn (ScriptNode $statement): array => $statement->uses(), $this->statements());
        $conditionUses = $this->condition->uses();
        $branchUses = array_merge(...$statementUses);

        return [
            $this->type,
            ...$conditionUses,
            ...$branchUses,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(ScriptRun $run): Generator
    {
        $chosen = $this->condition->holds($run) ? $this->children : $this->otherwise;

        yield from $run->runBlock($chosen, []);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->condition->validateWith($validation);

        $validation->validateBlockInScope($this->children, $this->condition->testedActorScope());
        $validation->validateBlockOutsideScope($this->otherwise, $this->condition->onlyTestedActorScope());
    }

    /**
     * The statements of both branches.
     *
     * @return list<ScriptNode>
     */
    private function statements(): array
    {
        return [
            ...$this->children,
            ...$this->otherwise,
        ];
    }
}
