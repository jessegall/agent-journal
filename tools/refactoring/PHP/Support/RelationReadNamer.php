<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Illuminate\Support\Str;

/**
 * The names of the reads the relation API has for one relation.
 */
final readonly class RelationReadNamer
{
    public function __construct(
        private string $relation,
        private bool $takesValues = false,
    ) {}

    /**
     * The read of every record; a relation without values keeps get for the records with given ids.
     */
    public function records(): string
    {
        return ($this->takesValues ? 'get' : 'all').Str::studly($this->relation);
    }

    /**
     * The read of the first record.
     */
    public function first(): string
    {
        return 'first'.$this->record();
    }

    /**
     * The read of the records' ids.
     */
    public function ids(): string
    {
        return Str::camel($this->record()).'Ids';
    }

    /**
     * The question whether there is any record.
     */
    public function has(): string
    {
        return 'has'.Str::studly($this->relation);
    }

    /**
     * The number of records.
     */
    public function count(): string
    {
        return 'count'.Str::studly($this->relation);
    }

    /**
     * One record as the names write it.
     */
    private function record(): string
    {
        return Str::studly(Str::singular($this->relation));
    }
}
