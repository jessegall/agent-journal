<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Scripting\Enums\ScriptType;

/**
 * A store a script declares, as its validation reads it: the words that declare it, the name its value is kept as, the
 * name the script calls it, the type of its first value and its line.
 */
final readonly class StoreDeclaration
{
    /**
     * @param  string  $words  such as ACTOR STORE
     * @param  string  $keptName
     * @param  string  $name
     * @param  Option<ScriptType>  $type
     * @param  int  $line
     */
    public function __construct(
        public string $words,
        public string $keptName,
        public string $name,
        public int $line,
        public Option $type = new None(),
    ) {}

    /**
     * The key of the store among those of the script: its words and the name its value is kept as.
     */
    public function key(): string
    {
        return $this->words.' '.$this->keptName;
    }
}
