<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives each named column that holds an id the type of that id, and keeps its values, indexes, default and null rule.
 */
abstract class IdColumnMigration extends Migration
{
    /**
     * The type of an id of the journal.
     */
    private const string ID_TYPE = 'char(26)';

    /**
     * How often a table is tried at most, when a running journal holds it.
     */
    private const int ATTEMPTS = 10;

    /**
     * Each table is changed in a transaction of its own, so none is held while the next one is waited for.
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * The columns that hold an id, by their table.
     *
     * @return array<string, list<string>>
     */
    abstract protected function columns(): array;

    /**
     * Changes the columns of each table in one statement, so the table is written anew once. Running it again after a
     * failure changes only what was left. The table is counted after it, as a changed column has no statistics.
     */
    public function up(): void
    {
        $grammar = Schema::getConnection()->getSchemaGrammar();

        foreach ($this->columns() as $table => $columns) {
            $changes = array_map(
                static fn (string $column): string => 'alter column '.$grammar->wrap($column).' type '.self::ID_TYPE,
                $columns,
            );

            $wrappedTable = $grammar->wrapTable($table);
            $joinedChanges = implode(', ', $changes);

            $change = "alter table {$wrappedTable} {$joinedChanges}";

            DB::transaction(static fn (): bool => DB::statement($change), self::ATTEMPTS);
            DB::statement("analyze {$wrappedTable}");
        }
    }
}
