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
     */
    public function __construct(
        public readonly string $name,
        public readonly array $types,
        public readonly array $lengths,
        public readonly array $uniques,
    ) {}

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
