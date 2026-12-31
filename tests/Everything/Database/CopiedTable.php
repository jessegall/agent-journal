<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Engine\Data\JournalDto;

/**
 * A table as the database describes it: its columns, and the columns no two rows share.
 */
final class CopiedTable extends JournalDto
{
    /**
     * @param  string  $name
     * @param  array<string, string>  $types  the type of each column, by its name
     * @param  array<string, int>  $lengths  the most characters of each column that has such a limit
     * @param  list<list<string>>  $uniques  the columns of each unique index
     * @param  list<list<string>>  $closedUniques  those of them in which two empty columns are the same
     */
    public function __construct(
        public readonly string $name,
        public readonly array $types,
        public readonly array $lengths,
        public readonly array $uniques,
        public readonly array $closedUniques,
    ) {}

    /**
     * Whether an index leaves out a row that has nothing in one of its columns.
     *
     * @param  list<string>  $columns
     * @return bool
     */
    public function leavesOutEmpty(array $columns): bool
    {
        return ! in_array($columns, $this->closedUniques, true);
    }

    /**
     * Whether the column holds a whole number.
     */
    public function isNumber(string $column): bool
    {
        return in_array($this->types[$column], ['smallint', 'integer', 'bigint'], true);
    }

    /**
     * Whether the column holds a moment.
     */
    public function isTime(string $column): bool
    {
        return str_starts_with($this->types[$column], 'timestamp');
    }

    /**
     * Whether the column holds a text of its own, and no JSON.
     */
    public function isText(string $column): bool
    {
        return in_array($this->types[$column], ['character varying', 'character', 'text'], true);
    }
}
