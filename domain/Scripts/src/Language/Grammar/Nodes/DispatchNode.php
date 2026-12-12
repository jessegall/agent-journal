<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;

/**
 * DISPATCH with a command's class and its named values.
 */
final readonly class DispatchNode implements StatementNode
{
    /**
     * @param  list<ArgumentNode>  $arguments
     */
    public function __construct(
        public string $commandClass,
        public array $arguments,
        public SourcePosition $position,
    ) {}

    public function keyword(): string
    {
        return 'DISPATCH';
    }

    public function summary(): string
    {
        return $this->commandClass;
    }

    public function run(ScriptEvaluation $evaluation): iterable
    {
        $values = [];

        foreach ($this->arguments as $argument) {
            $values[$argument->name] = $argument->value->valueIn($evaluation);
        }

        yield $evaluation->commandOf($this->commandClass, $values);
    }

    public function validate(ScriptValidator $validator): void
    {
        $validator->command($this->commandClass, $this->position);

        foreach ($this->arguments as $argument) {
            $argument->value->validate($validator);
        }
    }
}
