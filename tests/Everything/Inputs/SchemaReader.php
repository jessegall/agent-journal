<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use Illuminate\Database\Connection;

/**
 * Reads the tables of a database, their columns and their foreign keys once for a process, as no test changes them.
 */
final class SchemaReader
{
    /**
     * @var array<string, list<array<string, mixed>>>
     */
    private static array $foreignKeys = [];

    /**
     * @var array<string, list<string>>
     */
    private static array $columns = [];

    /**
     * @var array<string, list<string>>
     */
    private static array $tables = [];

    public function __construct(private readonly Connection $connection) {}

    /**
     * The foreign keys of the table.
     *
     * @param  string  $table
     * @return list<array<string, mixed>>
     */
    public function foreignKeys(string $table): array
    {
        return self::$foreignKeys[$this->keyOf($table)] ??= $this->connection->getSchemaBuilder()->getForeignKeys($table);
    }

    /**
     * Whether the table has all of these columns.
     *
     * @param  string  $table
     * @param  list<string>  $columns
     * @return bool
     */
    public function hasColumns(string $table, array $columns): bool
    {
        $known = self::$columns[$this->keyOf($table)] ??= $this->connection->getSchemaBuilder()->getColumnListing($table);

        return array_diff($columns, $known) === [];
    }

    /**
     * The names of the tables.
     *
     * @return list<string>
     */
    public function tables(): array
    {
        return self::$tables[$this->connection->getDatabaseName()] ??= array_column(
            $this->connection->getSchemaBuilder()->getTables('public'),
            'name',
        );
    }

    /**
     * What a table is kept under.
     */
    private function keyOf(string $table): string
    {
        return "{$this->connection->getDatabaseName()}.{$table}";
    }
}
