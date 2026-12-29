<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use Illuminate\Database\Connection;
use PDO;

/**
 * Reads from the database itself how its tables are built.
 */
final readonly class CopiedTableReader
{
    private const string COLUMNS = <<<'SQL'
        select table_name, column_name, data_type, character_maximum_length
        from information_schema.columns
        where table_schema = 'public' and is_generated = 'NEVER' and is_identity = 'NO'
        order by table_name, ordinal_position
        SQL;

    private const string UNIQUES = <<<'SQL'
        select t.relname as table_name, string_agg(a.attname, ',' order by k.position) as columns
        from pg_index i
        join pg_class t on t.oid = i.indrelid
        cross join lateral unnest(i.indkey) with ordinality as k(number, position)
        join pg_attribute a on a.attrelid = t.oid and a.attnum = k.number
        where i.indisunique and t.relnamespace = 'public'::regnamespace
        group by t.relname, i.indexrelid
        order by t.relname, i.indexrelid
        SQL;

    public function __construct(private Connection $connection) {}

    /**
     * Every table of the database, by its name.
     *
     * @return array<string, CopiedTable>
     */
    public function all(): array
    {
        $types = [];
        $lengths = [];
        $uniques = [];

        foreach ($this->rowsOf(self::COLUMNS) as $column) {
            $types[$column->table_name][$column->column_name] = $column->data_type;

            if ($column->character_maximum_length !== null) {
                $lengths[$column->table_name][$column->column_name] = $column->character_maximum_length;
            }
        }

        foreach ($this->rowsOf(self::UNIQUES) as $index) {
            $uniques[$index->table_name][] = explode(',', $index->columns);
        }

        $tables = [];

        foreach ($types as $name => $columns) {
            $tables[$name] = new CopiedTable($name, $columns, $lengths[$name] ?? [], $uniques[$name] ?? []);
        }

        return $tables;
    }

    /**
     * What the database says of itself, which is read whole and past the limit on records.
     *
     * @param  string  $query
     * @return iterable<object>
     */
    private function rowsOf(string $query): iterable
    {
        return $this->connection->getPdo()->query($query, PDO::FETCH_OBJ);
    }
}
