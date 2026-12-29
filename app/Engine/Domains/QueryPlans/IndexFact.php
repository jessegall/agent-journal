<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What the database says of one index: the table it belongs to, whether it covers only some rows, its first
 * column and those of the other indexes of the table.
 */
final readonly class IndexFact
{
    /**
     * @param  string  $table  the table the index belongs to
     * @param  bool  $isPartial  whether the index covers only the rows of its own condition
     * @param  list<string>  $otherFirstColumns  the first columns of the other indexes that cover every row of the table
     * @param  list<string>  $uniqueColumns  the columns of the table that hold each value once, such as its id
     * @param  Option<string>  $firstColumn  the first column of the index, none for an expression
     */
    public function __construct(
        public string $table,
        public bool $isPartial,
        public array $otherFirstColumns = [],
        public array $uniqueColumns = [],
        public Option $firstColumn = new None(),
    ) {}
}
