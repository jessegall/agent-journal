<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;

/**
 * One statement of a handler.
 *
 * @phpstan-import-type ScriptOutput from ScriptEvaluation
 */
interface StatementNode extends Node
{
    /**
     * The keyword the statement begins with, such as YIELD.
     */
    public function keyword(): string;

    /**
     * What follows the keyword, as the flow shows it.
     */
    public function summary(): string;

    /**
     * Runs the statement and gives what it says to the agent or does.
     *
     * @return iterable<ScriptOutput>
     */
    public function run(ScriptEvaluation $evaluation): iterable;

    /**
     * Hands the validator what the statement names.
     */
    public function validate(ScriptValidator $validator): void;
}
