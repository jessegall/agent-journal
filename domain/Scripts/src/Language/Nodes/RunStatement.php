<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

use Domain\Scripts\Language\ScriptRun;
use Domain\Scripts\Language\ScriptSyntaxError;

/**
 * RUN with the key of the command it runs: read as before, refused until the shell runs commands for scripts.
 */
final readonly class RunStatement implements Statement
{
    public function __construct(public string $commandKey) {}

    /**
     * Gives nothing, as RUN is not available yet.
     */
    public function run(ScriptRun $run): iterable
    {
        return [];
    }

    public function assertRunnable(): void
    {
        throw ScriptSyntaxError::at(0, 'RUN is not available yet.');
    }

    public function operands(): array
    {
        return [];
    }
}
