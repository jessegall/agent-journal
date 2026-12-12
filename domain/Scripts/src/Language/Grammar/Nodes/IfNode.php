<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * IF with its condition, its statements, and the statements after ELSE.
 */
final readonly class IfNode implements StatementNode
{
    /**
     * @param  list<StatementNode>  $then
     * @param  list<StatementNode>  $otherwise
     */
    public function __construct(
        public ConditionNode $condition,
        public string $conditionText,
        public array $then,
        public array $otherwise,
        public SourcePosition $position,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return 'IF';
    }

    #[Override]
    public function summary(): string
    {
        return $this->conditionText;
    }

    #[Override]
    public function run(ScriptEvaluation $evaluation): iterable
    {
        $chosen = $this->condition->holds($evaluation) ? $this->then : $this->otherwise;

        foreach ($chosen as $statement) {
            yield from $statement->run($evaluation);
        }
    }

    #[Override]
    public function validate(ScriptValidator $validator): void
    {
        $this->condition->validate($validator);

        foreach ([
            ...$this->then,
            ...$this->otherwise,
        ] as $statement) {
            $statement->validate($validator);
        }
    }
}
