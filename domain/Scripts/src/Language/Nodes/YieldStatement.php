<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

use App\Engine\States\ContextLine;
use Domain\Scripts\Language\ScriptRun;

/**
 * YIELD with the text the agent reads.
 */
final readonly class YieldStatement implements Statement
{
    public function __construct(public string $text, public int $line) {}

    /**
     * Gives the text as a line the agent reads.
     */
    public function run(ScriptRun $run): iterable
    {
        yield new ContextLine($this->text);
    }

    public function assertRunnable(): void {}

    public function operands(): array
    {
        return [];
    }

    public function keyword(): string
    {
        return 'YIELD';
    }

    public function summary(): string
    {
        return "\"{$this->text}\"";
    }
}
