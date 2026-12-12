<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

use Domain\Scripts\Language\ScriptRun;

/**
 * IF, its statements, and the statements after ELSE.
 */
final readonly class IfStatement implements Statement
{
    /**
     * @param  list<Statement>  $then
     * @param  list<Statement>  $otherwise
     */
    public function __construct(
        public Condition $condition,
        public array $then,
        public array $otherwise,
        public int $line,
        public string $conditionText,
    ) {}

    /**
     * Runs the statements of the branch the condition chooses.
     */
    public function run(ScriptRun $run): iterable
    {
        $chosen = $this->otherwise;

        if ($this->condition->holds($run->objects)) {
            $chosen = $this->then;
        }

        foreach ($chosen as $statement) {
            yield from $statement->run($run);
        }
    }

    public function assertRunnable(): void
    {
        foreach ($this->statements() as $statement) {
            $statement->assertRunnable();
        }
    }

    public function operands(): array
    {
        $inside = array_map(static fn (Statement $statement): array => $statement->operands(), $this->statements());

        $insideOperands = array_merge(...$inside);
        $conditionOperands = $this->condition->operands();

        return [
            ...$conditionOperands,
            ...$insideOperands,
        ];
    }

    /**
     * The statements of both branches.
     *
     * @return list<Statement>
     */
    private function statements(): array
    {
        return [
            ...$this->then,
            ...$this->otherwise,
        ];
    }

    public function keyword(): string
    {
        return 'IF';
    }

    public function summary(): string
    {
        return $this->conditionText;
    }
}
