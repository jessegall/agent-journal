<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\IdColumnMigration;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Override;
use ReflectionMethod;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(IdColumnMigration::class)]
final class IdColumnMigrationTest extends EngineTestCase
{
    /**
     * The values a check of a table asks of the row with every column filled, and of the row with what may be empty left so.
     */
    private const array CHECKED_VALUES = [
        'chat_marks' => [
            [
                'type' => 'work-message',
                'subject' => null,
                'boxed_inbox_id' => null,
                'boxed_from' => null,
                'agent_change' => null,
            ],
            [
                'type' => 'talk',
                'subject' => 'subject',
                'bulk_id' => null,
                'agent_change' => null,
                'boxed_from' => null,
            ],
        ],
        'tasks' => [
            [
                'holding' => 'held',
                'place' => 'project',
                'project_id' => '01PLANTEDPROJECT0000000000',
            ],
            [
                'holding' => 'none',
                'place' => 'none',
            ],
        ],
    ];

    #[WritesRecords('a row in every table with its id columns as texts, as they stood before the upgrade')]
    public function test_an_upgrade_gives_every_id_column_the_type_of_an_id_and_keeps_its_rows_and_indexes(): void
    {
        $migrations = $this->migrations();
        $columns = array_merge_recursive(...array_map($this->columnsOf(...), $migrations));

        DB::statement('set local session_replication_role = replica');

        foreach ($columns as $table => $names) {
            $this->makeTexts($table, $names);
        }

        foreach ($columns as $table => $names) {
            $this->insertRows($table, $names);
        }

        $tables = array_keys($columns);
        $rows = $this->rowsOf($tables);
        $rules = $this->rulesOf($tables);
        $indexes = $this->indexesOf($tables);

        foreach ($migrations as $migration) {
            $migration->up();
        }

        foreach ($columns as $table => $names) {
            $types = array_column(Schema::getColumns($table), 'type', 'name');

            foreach ($names as $name) {
                $this->assertSame('character(26)', $types[$name], "{$table}.{$name}");
            }
        }

        $this->assertEquals($rows, $this->rowsOf($tables));
        $this->assertSame($rules, $this->rulesOf($tables));
        $this->assertSame($indexes, $this->indexesOf($tables));
    }

    public function test_each_table_is_changed_in_a_transaction_of_its_own_and_counted_after_it(): void
    {
        $migration = new class extends IdColumnMigration
        {
            #[Override]
            protected function columns(): array
            {
                return ['inboxes' => ['id'], 'messages' => ['id']];
            }
        };
        $changes = [];

        Event::listen(static function (QueryExecuted $query) use (&$changes): void {
            $changes[] = strtok($query->sql, ' ');
        });
        Event::listen(static function (TransactionCommitted $committed) use (&$changes): void {
            $changes[] = 'commit';
        });

        $migration->up();

        $this->assertFalse($migration->withinTransaction);
        $this->assertSame(['alter', 'commit', 'analyze', 'alter', 'commit', 'analyze'], $changes);
    }

    /**
     * The migrations that type id columns, in the order they run.
     *
     * @return list<IdColumnMigration>
     */
    private function migrations(): array
    {
        $files = [
            ...File::glob(base_path('app/Engine/*/migrations/*_type_the_id_columns_of_*.php')),
            ...File::glob(base_path('app/Engine/Drivers/*/migrations/*_type_the_id_columns_of_*.php')),
            ...File::glob(base_path('domain/*/database/migrations/*_type_the_id_columns_of_*.php')),
            ...File::glob(base_path('domain/Core/*/database/migrations/*_type_the_id_columns_of_*.php')),
        ];

        usort($files, static fn (string $first, string $second): int => basename($first) <=> basename($second));

        return array_map(static fn (string $file): IdColumnMigration => require $file, $files);
    }

    /**
     * The columns a migration types, by their table.
     *
     * @param  IdColumnMigration  $migration
     * @return array<string, list<string>>
     */
    private function columnsOf(IdColumnMigration $migration): array
    {
        return new ReflectionMethod($migration, 'columns')->invoke($migration);
    }

    /**
     * Gives the columns back the type they had before.
     *
     * @param  string  $table
     * @param  list<string>  $columns
     */
    private function makeTexts(string $table, array $columns): void
    {
        $changes = array_map(static fn (string $column) => "alter column {$column} type varchar(64)", $columns);

        DB::statement("alter table {$table} ".implode(', ', $changes));
    }

    /**
     * Adds a row with every column filled and one with each column that may be empty left so.
     *
     * @param  string  $table
     * @param  list<string>  $idColumns
     */
    #[WritesRecords('rows of tables as they stood before the change of their id columns, which no command makes')]
    private function insertRows(string $table, array $idColumns): void
    {
        foreach ([true, false] as $number => $isFull) {
            $row = [];

            foreach (Schema::getColumns($table) as $column) {
                $isAsked = ! $column['nullable'] && $column['default'] === null;
                $isId = in_array($column['name'], $idColumns, true);

                if ($column['auto_increment'] || (! $isAsked && ! $isId && $column['name'] !== 'id')) {
                    continue;
                }

                $row[$column['name']] = ! $isFull && $column['nullable']
                    ? null
                    : $this->valueFor($column, $isId, $number);
            }

            DB::table($table)->insert([...$row, ...(self::CHECKED_VALUES[$table][$number] ?? [])]);
        }
    }

    /**
     * A value the column takes, another one for each row; columns of one name get the same id, as a reference asks.
     *
     * @param  array{name: string, type_name: string, type: string}  $column
     * @param  bool  $isId
     * @param  int  $number
     * @return string|int|bool
     */
    private function valueFor(array $column, bool $isId, int $number): string|int|bool
    {
        if ($isId || $column['type'] === 'character(26)') {
            return '01'.Str::upper(substr(md5($column['name'].$number), 0, 24));
        }

        return match ($column['type_name']) {
            'bool' => false,
            'int2', 'int4', 'int8', 'numeric', 'float4', 'float8' => $number + 1,
            'timestamp', 'timestamptz', 'date' => '2026-12-29 10:00:0'.$number,
            'json', 'jsonb' => '[]',
            default => (string) ($number + 1),
        };
    }

    /**
     * Every row of the tables.
     *
     * @param  list<string>  $tables
     * @return array<string, list<string>>
     */
    private function rowsOf(array $tables): array
    {
        $rows = [];

        foreach ($tables as $table) {
            $rows[$table] = DB::table($table)->selectRaw("row_to_json({$table}.*)::text as row")
                ->orderByRaw('1')->pluck('row')->all();
        }

        return $rows;
    }

    /**
     * The default and the null rule of every column of the tables.
     *
     * @param  list<string>  $tables
     * @return array<string, list<array{string, bool, mixed}>>
     */
    private function rulesOf(array $tables): array
    {
        $rules = [];

        foreach ($tables as $table) {
            $rules[$table] = array_map(
                static fn (array $column): array => [$column['name'], $column['nullable'], $column['default']],
                Schema::getColumns($table),
            );
        }

        return $rules;
    }

    /**
     * The indexes and constraints of the tables, by name, each as one text.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function indexesOf(array $tables): array
    {
        $indexes = DB::table('pg_indexes')->where('schemaname', 'public')->whereIn('tablename', $tables)
            ->selectRaw("string_agg(indexdef, ';' order by indexname) as names")->value('names');

        $constraints = DB::table('pg_constraint')->whereIn(DB::raw('conrelid::regclass::text'), $tables)
            ->selectRaw("string_agg(conname, ';' order by conname) as names")->value('names');

        return [$indexes, $constraints];
    }
}
