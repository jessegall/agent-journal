<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

use App\Engine\Bus\Command;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Language\ScriptRun;

/**
 * One statement of a handler: what it yields when it runs, and what it refuses when its script is saved.
 */
interface Statement
{
    /**
     * The line the statement stands on.
     */
    public int $line { get; }

    /**
     * Runs the statement and gives what it says to the agent or does.
     *
     * @return iterable<ContextLine|StateResponse|Command>
     */
    public function run(ScriptRun $run): iterable;

    /**
     * Refuses what the journal cannot run, with a ScriptSyntaxError.
     */
    public function assertRunnable(): void;

    /**
     * The fields the statement and the statements inside it read.
     *
     * @return list<Operand>
     */
    public function operands(): array;

    /**
     * The keyword the statement begins with, such as RUN.
     */
    public function keyword(): string;

    /**
     * What follows the keyword, as the flow shows it.
     */
    public function summary(): string;
}
