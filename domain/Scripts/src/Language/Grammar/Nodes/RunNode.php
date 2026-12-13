<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * RUN with the key of the command it runs: it reads, and is refused until the shell runs commands for scripts.
 */
final readonly class RunNode implements StatementNode
{
    public function __construct(public string $commandKey, public SourcePosition $position) {}

    #[Override]
    public function keyword(): string
    {
        return 'RUN';
    }

    #[Override]
    public function summary(): string
    {
        return $this->commandKey;
    }

    #[Override]
    public function run(ScriptEvaluation $evaluation): iterable
    {
        return [];
    }

    #[Override]
    public function validate(ScriptValidator $validator): void
    {
        $validator->refuse($this->position, __('scripts.language.grammar.nodes.run.validate.refuse'));
    }
}
