<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * What a name of a Vue file's script stands for.
 */
final readonly class ScriptValue
{
    /**
     * @param  ScriptRole  $role  how a template uses it
     * @param  ScriptType|null  $type  its type; none when the script does not say it
     * @param  list<ScriptType>  $parameters  what a function takes, by the names of its parameters
     */
    public function __construct(
        public ScriptRole $role,
        public ScriptType|null $type = null,
        public array $parameters = [],
    ) {}
}
