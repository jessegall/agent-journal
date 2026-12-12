<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;

/**
 * YIELD with the text the agent reads.
 */
final readonly class YieldNode implements StatementNode
{
    public function __construct(public string $text, public SourcePosition $position) {}

    public function keyword(): string
    {
        return 'YIELD';
    }

    public function summary(): string
    {
        return "\"{$this->text}\"";
    }

    public function run(ScriptEvaluation $evaluation): iterable
    {
        yield $evaluation->lineOf($this->text);
    }

    public function validate(ScriptValidator $validator): void {}
}
