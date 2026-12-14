<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Bus\Command;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\Scripting\ScriptNode;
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
     * Runs the statements with the names given to them, which the run forgets after the last one.
     *
     * @param  list<ScriptNode>  $statements
     * @param  array<string, mixed>  $names
     * @return iterable<mixed>
     */
    public function runBlock(array $statements, array $names): iterable;

    /**
     * Gives the name a value until the end of the block that runs.
     */
    public function defineName(string $name, mixed $value): void;

    /**
     * Gives a store a new value, which the lines after it read.
     */
    public function setStore(string $name, mixed $value): void;

    /**
     * Makes a store start at its first value again for the lines after it.
     */
    public function clearStore(string $name): void;

    /**
     * The items of a list value, in their order; none for a value that is no list.
     *
     * @param  mixed  $list
     * @return list<mixed>
     */
    public function itemsOf(mixed $list): array;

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

    /**
     * The command that opens the page the script names with its value for the actor; none when the actor may not see
     * that page, or a line saying why it could not be built.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @return list<Command|ContextLine>
     */
    public function pageOf(string $name, mixed $value): array;
}
