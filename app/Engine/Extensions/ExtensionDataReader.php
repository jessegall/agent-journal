<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Extensions\Dto\ExtensionRelations;
use App\Engine\Extensions\Dto\ExtensionSize;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;

/**
 * Reads which tables and sequences of an extension are in the database, and how many rows each table holds. A name kept
 * with a version only counts when it follows from the key of its extension.
 */
final readonly class ExtensionDataReader
{
    public function __construct(private DatabaseManager $database) {}

    /**
     * The tables and sequences of each extension by its id, with one question however many there are.
     *
     * @param  iterable<Extension>  $extensions
     * @return array<string, ExtensionRelations>
     */
    #[KeyedByName('the id of the extension')]
    public function relationsOf(iterable $extensions): array
    {
        $owners = [];

        foreach ($extensions as $extension) {
            foreach ($extension->plainTableNames() as $name) {
                $owners[$name] = $extension->id;
            }
        }

        if ($owners === []) {
            return [];
        }

        $marks = implode(', ', array_fill(0, count($owners), '?'));

        $found = $this->database->connection()->select(
            'SELECT c.relname AS name, c.relkind AS type FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace '
            ."WHERE n.nspname = 'public' AND c.relname IN ({$marks}) ORDER BY c.relname",
            array_keys($owners),
        );

        $tables = [];
        $sequences = [];

        foreach ($found as $relation) {
            $owner = $owners[$relation->name];

            $tables[$owner] ??= [];

            $sequences[$owner] ??= [];

            if (in_array($relation->type, ['r', 'p'], true)) {
                $tables[$owner][] = $relation->name;
            } elseif ($relation->type === 'S') {
                $sequences[$owner][] = $relation->name;
            }
        }

        $relations = [];

        foreach ($tables as $owner => $names) {
            $relations[$owner] = new ExtensionRelations($names, $sequences[$owner]);
        }

        return $relations;
    }

    /**
     * How many rows each table of each extension holds, by the name without the prefix, such as 2 of goals.
     *
     * @param  iterable<Extension>  $extensions
     * @return array<string, array<string, int>>
     */
    public function countsOf(iterable $extensions): array
    {
        $prefixes = [];

        foreach ($extensions as $extension) {
            $prefixes[$extension->id] = ExtensionTableName::prefixOf($extension->key);
        }

        $selects = [];
        $labels = [];

        foreach ($this->relationsOf($extensions) as $id => $relations) {
            foreach ($relations->tables as $table) {
                $place = count($labels);

                $labels[] = [$id, $this->labelOf($table, $prefixes[$id])];

                $selects[] = "SELECT {$place} AS place, count(*) AS amount FROM public.\"{$table}\"";
            }
        }

        if ($selects === []) {
            return [];
        }

        $counts = [];

        foreach ($this->database->connection()->select(implode(' UNION ALL ', $selects)) as $row) {
            [$id, $label] = $labels[$row->place];

            $counts[$id][$label] = (int) $row->amount;
        }

        return $counts;
    }

    /**
     * The bytes and the number of the tables of the extension, their indexes included.
     *
     * @param  Extension  $extension
     * @return ExtensionSize
     */
    public function sizeOf(Extension $extension): ExtensionSize
    {
        return Option::fromArraysValue($this->relationsOf([$extension]), $extension->id)
            ->map(static fn (ExtensionRelations $found): array => $found->tables)
            ->filter(static fn (array $tables): bool => $tables !== [])
            ->map($this->sizeOfTables(...))
            ->getOrElse(new ExtensionSize());
    }

    /**
     * The bytes and the number of the tables, their indexes included.
     *
     * @param  list<string>  $tables
     * @return ExtensionSize
     */
    private function sizeOfTables(array $tables): ExtensionSize
    {
        $sizes = array_map(
            static fn (string $table): string => "pg_total_relation_size('public.\"{$table}\"')",
            $tables,
        );

        $total = $this->database->connection()->selectOne('SELECT '.implode(' + ', $sizes).' AS bytes');

        return new ExtensionSize((int) $total->bytes, count($tables));
    }

    /**
     * The words of a table's name after the prefix.
     *
     * @param  string  $table
     * @param  string  $prefix
     * @return string
     */
    private function labelOf(string $table, string $prefix): string
    {
        $rest = $this->restOfTable($table, $prefix);

        return str_replace('_', ' ', $rest);
    }

    /**
     * The table name after the prefix.
     */
    private function restOfTable(string $table, string $prefix): string
    {
        if ($table === $prefix) {
            return $table;
        }

        return Str::after($table, "{$prefix}_");
    }
}
