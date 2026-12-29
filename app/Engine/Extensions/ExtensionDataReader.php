<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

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
    /**
     * A name that stands safely in a statement.
     */
    private const string PLAIN_NAME = '~^[a-z][a-z0-9_]*$~D';

    public function __construct(private DatabaseManager $database) {}

    /**
     * The tables and sequences of each extension by its id, with one question however many there are.
     *
     * @param  iterable<Extension>  $extensions
     * @return array<string, array{tables: list<string>, sequences: list<string>}>
     */
    public function relationsOf(iterable $extensions): array
    {
        $owners = [];

        foreach ($extensions as $extension) {
            foreach ($this->namesOf($extension) as $name) {
                $owners[$name] = $extension->id;
            }
        }

        if ($owners === []) {
            return [];
        }

        $marks = implode(', ', array_fill(0, count($owners), '?'));

        $found = $this->database->connection()->select(
            'SELECT c.relname AS name, c.relkind AS kind FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace '
            ."WHERE n.nspname = 'public' AND c.relname IN ({$marks}) ORDER BY c.relname",
            array_keys($owners),
        );

        $relations = [];

        foreach ($found as $relation) {
            $owner = $owners[$relation->name];

            $relations[$owner] ??= [
                'tables' => [],
                'sequences' => [],
            ];

            if (in_array($relation->kind, ['r', 'p'], true)) {
                $relations[$owner]['tables'][] = $relation->name;
            } elseif ($relation->kind === 'S') {
                $relations[$owner]['sequences'][] = $relation->name;
            }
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
            foreach ($relations['tables'] as $table) {
                $place = count($labels);

                $labels[] = [$id, $this->labelOf($table, $prefixes[$id])];

                $selects[] = __('core.engine.extensions.counts_of', [
                    'place' => $place,
                    'table' => $table,
                ]);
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
     * @return array{bytes: int, tables: int}
     */
    public function sizeOf(Extension $extension): array
    {
        return Option::fromArraysValue($this->relationsOf([$extension]), $extension->id)
            ->map(static fn (array $found): array => $found['tables'])
            ->filter(static fn (array $tables): bool => $tables !== [])
            ->map($this->sizeOfTables(...))
            ->getOrElse([
                'bytes' => 0,
                'tables' => 0,
            ]);
    }

    /**
     * The bytes and the number of the tables, their indexes included.
     *
     * @param  list<string>  $tables
     * @return array{bytes: int, tables: int}
     */
    private function sizeOfTables(array $tables): array
    {
        $sizes = array_map(
            static fn (string $table): string => "pg_total_relation_size('public.\"{$table}\"')",
            $tables,
        );

        $total = $this->database->connection()->selectOne('SELECT '.implode(' + ', $sizes).' AS bytes');

        return [
            'bytes' => (int) $total->bytes,
            'tables' => count($tables),
        ];
    }

    /**
     * The names kept for the extension that follow from its key.
     *
     * @param  Extension  $extension
     * @return list<string>
     */
    private function namesOf(Extension $extension): array
    {
        $kept = [];

        foreach ($extension->installedFacts() as $facts) {
            $kept = array_values(array_filter(
                $facts->tables,
                static fn (string $name): bool => preg_match(self::PLAIN_NAME, $name) === 1
                    && ExtensionTableName::belongsTo($name, $extension->key),
            ));
        }

        return $kept;
    }

    /**
     * @param  string  $table
     * @param  string  $prefix
     * @return string
     */
    private function labelOf(string $table, string $prefix): string
    {
        $rest = $table === $prefix ? $table : Str::after($table, "{$prefix}_");

        return str_replace('_', ' ', $rest);
    }
}
