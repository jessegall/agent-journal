<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * ON a trigger, and the statements it runs: the trigger is a hook moment's name or an event's class.
 */
final readonly class ScriptHandler
{
    /**
     * @param  list<Statement>  $statements
     */
    public function __construct(
        public string $trigger,
        public bool $isEvent,
        public array $statements,
        public int $line,
        public int $endLine,
    ) {}

    /**
     * The operands of every statement in the handler.
     *
     * @return list<Operand>
     */
    public function operands(): array
    {
        $operands = array_map(static fn (Statement $statement): array => $statement->operands(), $this->statements);

        return array_merge(...$operands);
    }
}
