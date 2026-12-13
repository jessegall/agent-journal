<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * The check of a script before it is saved: what a node names, and what it refuses, each with its line.
 */
interface ScriptValidation
{
    /**
     * Adds a problem unless the field is read from an object a script has.
     *
     * @param  non-empty-list<string>  $path
     */
    public function field(array $path, int $line): void;

    /**
     * Adds a problem unless the command a statement names exists.
     */
    public function command(string $class, int $line): void;

    /**
     * Adds a problem at the line.
     */
    public function refuse(int $line, string $reason): void;
}
