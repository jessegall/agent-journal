<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\Enums\ScriptType;
use App\Engine\Scripting\ScriptNode;
use App\Engine\Scripting\StoreDeclaration;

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
     * The type of each item of the list the field at the path holds; none when it is not known.
     *
     * @param  non-empty-list<string>  $path
     * @return Option<ScriptType>
     */
    public function itemType(array $path): Option;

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
     * Adds a problem unless the page a script names is registered and takes the value, of the type it has when that is
     * known.
     *
     * @param  string  $name
     * @param  Option<ScriptType>  $valueType
     * @param  int  $line
     */
    public function page(string $name, int $line, Option $valueType = new None()): void;

    /**
     * Adds a problem when the handler being validated waits for an event, as only a hook can be refused or stopped.
     */
    public function refuseUnderEvent(int $line, string $words): void;

    /**
     * Adds a problem when the handler being validated runs before a command, as nothing may change before the command
     * is allowed.
     */
    public function refuseBeforeCommand(int $line, string $words): void;

    /**
     * Adds a problem at the line.
     */
    public function refuse(int $line, string $reason): void;

    /**
     * Validates the statements with the names given to them, each with its type when it is known, and forgets the names
     * after them.
     *
     * @param  list<ScriptNode>  $statements
     * @param  array<string, Option<ScriptType>>  $names
     * @return void
     */
    public function validateBlock(array $statements, array $names): void;

    /**
     * Validates the statements of a branch that runs only for actors in the scope, when a scope is named.
     *
     * @param  list<ScriptNode>  $statements
     * @param  Option<string>  $scopeName
     */
    public function validateBlockInScope(array $statements, Option $scopeName = new None()): void;

    /**
     * Validates the statements of a branch that runs only for actors outside the scope, when a scope is named.
     *
     * @param  list<ScriptNode>  $statements
     * @param  Option<string>  $scopeName
     */
    public function validateBlockOutsideScope(array $statements, Option $scopeName = new None()): void;

    /**
     * Adds a problem when the block can run for a type of actor the line has no meaning for.
     *
     * @param  list<class-string<ActorType>>  $types  the types of actor the line works for; none for every type
     * @param  string  $words
     * @param  int  $line
     */
    public function requireActorTypes(array $types, string $words, int $line): void;

    /**
     * Gives the name its type, when known, until the end of the block being validated.
     *
     * @param  string  $name
     * @param  Option<ScriptType>  $type
     * @return void
     */
    public function defineName(string $name, Option $type = new None()): void;

    /**
     * Gives the script a store, of the type its first value has, which every block reads; refused when its name or the
     * store itself is there already.
     */
    public function defineStore(StoreDeclaration $store): void;

    /**
     * Adds a problem when the name a VAR or a loop gives is a store's or one of a block it stands in.
     */
    public function validateNewName(string $words, string $name, int $line): void;

    /**
     * Adds a problem unless the script declares a store of the name with the words.
     */
    public function clearStore(string $words, string $name, int $line): void;

    /**
     * Adds a problem unless the script has a store of the name that takes a value of the type.
     *
     * @param  string  $name
     * @param  Option<ScriptType>  $type
     * @param  int  $line
     * @return void
     */
    public function setStore(string $name, int $line, Option $type = new None()): void;
}
