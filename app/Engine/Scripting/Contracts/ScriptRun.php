<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Bus\Command;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\States\ContextLine;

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
     * Whether the actor reads the run's text in the reply of its hook, or later.
     */
    public function delivery(): ScriptDelivery;

    /**
     * What gives the actor the run is for the text a script sends: a line it reads, or a command that delivers it.
     */
    public function send(string $text): ContextLine|Command;

    /**
     * The command a script names with its values, which the actor runs, or a line saying why it could not be built.
     *
     * @param  string  $name
     * @param  array<string, mixed>  $values  by their names; one value without a name under the empty name
     * @return Command|ContextLine
     */
    public function commandOf(string $name, array $values): Command|ContextLine;
}
