<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;

/**
 * RUN with the key of the command it runs: it reads, and is refused until the shell runs commands for scripts.
 */
final readonly class RunNode implements StatementNode
{
    public function __construct(public string $commandKey, public SourcePosition $position) {}

    public function keyword(): string
    {
        return 'RUN';
    }

    public function summary(): string
    {
        return $this->commandKey;
    }

    public function run(ScriptEvaluation $evaluation): iterable
    {
        return [];
    }

    public function validate(ScriptValidator $validator): void
    {
        $validator->refuse($this->position, 'RUN is not available yet.');
    }
}
