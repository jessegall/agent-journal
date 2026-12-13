<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Bus\Command;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;

/**
 * One run of a script: what its nodes read, and what they give the actor or the bus.
 */
interface ScriptRun
{
    /**
     * The value of the field at the path; a path nothing holds reads as null.
     *
     * @param  list<string>  $path
     * @return mixed
     */
    public function valueAt(array $path): mixed;

    /**
     * The text as a line the actor reads.
     */
    public function lineOf(string $text): ContextLine;

    /**
     * The refusal of the hook for a condition that does not hold.
     */
    public function refusalOf(string $conditionText): StateResponse;

    /**
     * The command, which the actor runs, or a line saying why it could not be built.
     *
     * @param  array<string, mixed>  $values
     * @return Command|ContextLine
     */
    public function commandOf(string $class, array $values): Command|ContextLine;
}
