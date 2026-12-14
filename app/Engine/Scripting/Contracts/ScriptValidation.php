<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Scripting\Enums\ScriptType;
use PhpOption\Option;

/**
 * The check of a script before it is saved: what a node names, and what it refuses, each with its line.
 */
interface ScriptValidation
{
    /**
     * Adds a problem unless the field is read from an object a script has.
     *
     * @param  non-empty-list<string>  $path
     * @param  int  $line
     */
    public function field(array $path, int $line): void;

    /**
     * The type of the value the field at the path holds; none when it is not known.
     *
     * @param  non-empty-list<string>  $path
     * @return Option<ScriptType>
     */
    public function valueType(array $path): Option;

    /**
     * Adds a problem unless the command a script names is registered and takes these values: by their names, or one
     * value without a name, each with the type it has when that is known.
     *
     * @param  string  $name
     * @param  array<string, Option<ScriptType>>  $valueTypes
     * @param  int  $line
     */
    public function command(string $name, array $valueTypes, int $line): void;

    /**
     * Adds a problem when the handler being validated waits for an event, as only a hook can be refused or stopped.
     */
    public function refuseUnderEvent(int $line, string $words): void;

    /**
     * Adds a problem at the line.
     */
    public function refuse(int $line, string $reason): void;
}
