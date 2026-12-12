<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * YIELD with the text the agent reads.
 */
final readonly class YieldNode implements StatementNode
{
    public function __construct(public string $text, public SourcePosition $position) {}

    #[Override]
    public function keyword(): string
    {
        return 'YIELD';
    }

    #[Override]
    public function summary(): string
    {
        return "\"{$this->text}\"";
    }

    #[Override]
    public function run(ScriptEvaluation $evaluation): iterable
    {
        yield $evaluation->lineOf($this->text);
    }

    #[Override]
    public function validate(ScriptValidator $validator): void {}
}
