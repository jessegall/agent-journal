<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;

/**
 * One statement of a parsed script, with the line it came from: what is checked, and what runs.
 */
abstract class ScriptNode
{
    /**
     * The line the statement begins on.
     */
    abstract public int $line { get; }

    /**
     * The word the statement begins with, such as IF.
     */
    abstract public function keyword(): string;

    /**
     * What follows the word, as the flow shows it.
     */
    abstract public function summary(): string;

    /**
     * Runs the statement and gives what it says to the actor or sends to the bus.
     *
     * @param  ScriptRun  $run
     * @return iterable<mixed>
     */
    abstract public function run(ScriptRun $run): iterable;

    /**
     * Hands the validation what the statement names, before the script is saved.
     */
    abstract public function validate(ScriptValidation $validation): void;
}
