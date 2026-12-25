<?php

declare(strict_types=1);

namespace App\Engine\Records;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Gives records another type wherever the database names them, once they moved to another model under the same id: in the
 * columns that hold a type beside an id, and as a reference on its own or in a text, such as a message.
 */
final readonly class RecordTypeRenamer
{
    /**
     * The kinds of column that hold a text.
     *
     * @var list<string>
     */
    private const array TEXTS = ['character varying', 'text', 'json', 'jsonb'];

    public function __construct(private ConnectionInterface $connection) {}

    /**
     * Names every record of the type by its new one.
     */
    public function rename(string $from, string $to): void
    {
        $columns = $this->textColumns();

        foreach ($columns as $column) {
            $this->renameReferencesIn($column, $from, $to);
        }

        foreach ($columns->filter($this->isTypeOfRecord(...)) as $column) {
            $this->connection->table($column->table_name)
                ->where($column->column_name, $from)
                ->update([$column->column_name => $to]);
        }
    }

    /**
     * The columns of the journal that hold a text and are written, not worked out by the database.
     *
     * @return Collection<int, stdClass>
     */
    private function textColumns(): Collection
    {
        return $this->connection->table('information_schema.columns as columns')
            ->join('information_schema.tables as tables', static fn ($join) => $join
                ->on('tables.table_name', 'columns.table_name')
                ->on('tables.table_schema', 'columns.table_schema'))
            ->whereRaw('columns.table_schema = current_schema()')
            ->where('tables.table_type', 'BASE TABLE')
            ->where('columns.is_generated', 'NEVER')
            ->whereIn('columns.data_type', self::TEXTS)
            ->orderBy('columns.table_name')
            ->get(['columns.table_name', 'columns.column_name', 'columns.data_type']);
    }

    /**
     * Rewrites each reference to such a record in the column, such as rule:01J….
     */
    private function renameReferencesIn(stdClass $column, string $from, string $to): void
    {
        $grammar = $this->connection->getQueryGrammar();
        $name = $grammar->wrap($column->column_name);
        $table = $grammar->wrapTable($column->table_name);
        $pattern = "\\m{$from}:([0-9a-z]{26})\\M";

        $this->connection->update(
            "update {$table} set {$name} = regexp_replace({$name}::text, ?, ?, 'g')::{$column->data_type}"
                ." where {$name}::text ~ ?",
            [$pattern, "{$to}:\\1", $pattern],
        );
    }

    /**
     * Whether the column holds the type of a record, with the id of that record in the column beside it.
     */
    private function isTypeOfRecord(stdClass $column): bool
    {
        if (! str_ends_with($column->column_name, '_type')) {
            return false;
        }

        $id = substr($column->column_name, 0, -strlen('type')).'id';

        return $this->connection->getSchemaBuilder()->hasColumn($column->table_name, $id);
    }
}
