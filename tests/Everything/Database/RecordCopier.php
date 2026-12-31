<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use Illuminate\Database\Connection;
use Tests\Support\Attributes\WritesRecords;

/**
 * Fills the tables with copies of the records in them. Which columns name another record is seen from their values, and
 * which have to differ from the unique indexes, so a new table or column is copied by itself.
 */
#[WritesRecords('hundreds of thousands of records, which the commands make one by one in hours')]
final class RecordCopier
{
    /**
     * How many of the records of a table are copied, those around the central ones first.
     */
    private const int MOST_ORIGINALS = 3;

    /**
     * What stands for the number of a copy in the statement.
     */
    private const string NUMBER = 'copies.number';

    /**
     * The tables to copy, by their name.
     *
     * @var array<string, CopiedTable>
     */
    private array $tables;

    /**
     * The records that are copied, by their table.
     *
     * @var array<string, list<array<string, mixed>>>
     */
    private array $originals = [];

    /**
     * The table of each record that is copied, by the id of the record.
     *
     * @var array<string, string>
     */
    private array $tableById = [];

    /**
     * @param  Connection  $connection
     * @param  list<string>  $names  the names of the tables to copy
     * @param  list<string>  $centralIds  the ids of the records that get the most
     * @param  list<string>  $singleIds  the ids of the records that have no copies, such as those of users
     */
    public function __construct(
        private readonly Connection $connection,
        array $names,
        private readonly array $centralIds,
        private readonly array $singleIds,
    ) {
        $all = new CopiedTableReader($connection)->all();

        $this->tables = array_intersect_key($all, array_flip($names));
    }

    /**
     * Copies the records of every table so many times, apart and together.
     *
     * @param  int  $count
     * @param  array<string, int>  $together  how many copies one record gets, for the tables in which that differs
     */
    public function copy(int $count, array $together = []): void
    {
        $this->readOriginals();

        // The first of a table is the one that gets many copies together.
        foreach ($this->originals as $name => $records) {
            usort(
                $records,
                fn (array $one, array $other): int => $this->centralityOf($other) <=> $this->centralityOf($one),
            );

            $this->originals[$name] = $records;
        }

        $this->dropUncopyable();

        // The copies of all tables stand for each other, whichever is written first.
        $this->connection->statement('set local session_replication_role = replica');

        foreach ($this->originals as $name => $records) {
            $table = $this->tables[$name];

            foreach ($records as $record) {
                $this->insertCopies($table, $record, CopyWay::Apart, $count);
            }

            $first = array_find(
                $records,
                fn (array $record): bool => $this->canCopy($table, $record, CopyWay::Together),
            );

            if ($first !== null) {
                $this->insertCopies($table, $first, CopyWay::Together, $together[$name] ?? $count);
            }
        }

        $this->connection->statement('set local session_replication_role = origin');

        $this->continueNumbers();
    }

    /**
     * The id of a copy, as the statements work it out.
     */
    public static function idOfCopy(string $id, CopyWay $way, int $number): string
    {
        return substr($id, 0, 10).substr(md5("{$id}{$way->value}{$number}"), 0, 16);
    }

    /**
     * Chooses the records that are copied: those of each table that name the most central records, with the records
     * those name themselves, as a copy belongs to a copy of them.
     */
    private function readOriginals(): void
    {
        $records = [];
        $places = [];

        foreach ($this->tables as $table) {
            foreach ($this->connection->table($table->name)->get() as $key => $found) {
                $record = (array) $found;

                if (in_array($record['id'] ?? '', $this->singleIds, true)) {
                    continue;
                }

                $records[$table->name][$key] = $record;

                if (is_string($record['id'] ?? null)) {
                    $places[$record['id']] = [$table->name, $key];
                }
            }
        }

        $chosen = [];

        foreach ($records as $name => $ofTable) {
            $scores = array_map($this->centralityOf(...), $ofTable);

            arsort($scores);

            foreach (array_keys(array_slice($scores, 0, self::MOST_ORIGINALS, true)) as $key) {
                $chosen[] = [$name, $key];
            }
        }

        // The list grows while it is walked, by the records each one names.
        for ($at = 0; $at < count($chosen); $at++) {
            [$name, $key] = $chosen[$at];

            if (isset($this->originals[$name][$key])) {
                continue;
            }

            $record = $records[$name][$key];
            $this->originals[$name][$key] = $record;

            if (is_string($record['id'] ?? null)) {
                $this->tableById[$record['id']] = $name;
            }

            foreach (array_filter($record, is_string(...)) as $value) {
                if (isset($places[self::idIn($value)])) {
                    $chosen[] = $places[self::idIn($value)];
                }
            }
        }
    }

    /**
     * How many central records the record names, itself counted more than once.
     *
     * @param  array<string, mixed>  $record
     * @return int
     */
    private function centralityOf(array $record): int
    {
        $named = array_filter($record, fn (mixed $value): bool => is_string($value)
            && in_array(self::idIn($value), $this->centralIds, true));

        return count($named) + (isset($named['id']) ? count($record) : 0);
    }

    /**
     * Leaves out what cannot differ enough from its copies, and then what can no longer because of that.
     */
    private function dropUncopyable(): void
    {
        do {
            $dropped = 0;

            foreach ($this->originals as $name => $records) {
                $kept = array_filter(
                    $records,
                    fn (array $record): bool => $this->canCopy($this->tables[$name], $record, CopyWay::Apart),
                );

                foreach (array_diff_key($records, $kept) as $record) {
                    unset($this->tableById[$record['id'] ?? '']);

                    $dropped++;
                }

                $this->originals[$name] = array_values($kept);
            }
        } while ($dropped > 0);
    }

    /**
     * Whether a copy of the record differs from it, and from the copies made the other way, in every unique index.
     *
     * @param  CopiedTable  $table
     * @param  array<string, mixed>  $record
     * @param  CopyWay  $way
     * @return bool
     */
    private function canCopy(CopiedTable $table, array $record, CopyWay $way): bool
    {
        $changed = $this->changedColumnsOf($table, $record, $way);

        return array_all($table->uniques, function (array $columns) use ($table, $record, $way, $changed): bool {
            if (self::isOpenIndex($table, $record, $columns)) {
                return true;
            }

            $differing = array_intersect($columns, $changed);

            if ($differing === [] || $way->is(CopyWay::Apart)) {
                return $differing !== [];
            }

            // The copies that hang together take the records they name from those apart, so another column has to stay.
            $isOwn = array_any(
                $differing,
                fn (string $column): bool => $column === 'id' || ! $this->namesCopied($record[$column]),
            );
            $staying = array_filter(
                array_diff($columns, $changed),
                fn (string $column): bool => $this->namesCopied($record[$column]),
            );

            return $isOwn || $staying !== [] || ! $this->isCopiedApart($table, $columns, $record);
        });
    }

    /**
     * Whether the copies apart differ in the columns only by the records they name.
     *
     * @param  CopiedTable  $table
     * @param  list<string>  $columns
     * @param  array<string, mixed>  $record
     * @return bool
     */
    private function isCopiedApart(CopiedTable $table, array $columns, array $record): bool
    {
        return array_intersect($columns, $this->changedColumnsOf($table, $record, CopyWay::Apart)) !== [];
    }

    /**
     * The columns that hold something else in each copy.
     *
     * @param  CopiedTable  $table
     * @param  array<string, mixed>  $record
     * @param  CopyWay  $way
     * @return list<string>
     */
    private function changedColumnsOf(CopiedTable $table, array $record, CopyWay $way): array
    {
        $changed = array_filter(
            array_keys($table->types),
            fn (string $column): bool => $column === 'id'
                || ($way->is(CopyWay::Apart) && $this->namesCopied($record[$column])),
        );

        foreach ($table->uniques as $columns) {
            if (array_intersect($columns, $changed) !== [] || self::isOpenIndex($table, $record, $columns)) {
                continue;
            }

            foreach ($this->columnToChange($table, $record, $columns) as $column) {
                $changed[] = $column;
            }
        }

        return array_values(array_unique($changed));
    }

    /**
     * The column that makes the copies differ in the index: a number, else the last that names a record with copies,
     * else a text that is no id; none when it has none of these.
     *
     * @param  CopiedTable  $table
     * @param  array<string, mixed>  $record
     * @param  list<string>  $columns
     * @return list<string>
     */
    private function columnToChange(CopiedTable $table, array $record, array $columns): array
    {
        $columns = array_filter($columns, static fn (string $column): bool => $record[$column] !== null);
        $numbers = array_filter($columns, $table->isNumber(...));
        $names = array_filter($columns, fn (string $column): bool => $this->namesCopied($record[$column]));

        $texts = array_filter($columns, fn (string $column): bool => $table->isText($column)
            && ! str_ends_with($column, '_type')
            && self::idIn($record[$column]) === '');

        return array_slice(array_reverse([...$texts, ...$names, ...$numbers]), 0, 1);
    }

    /**
     * Whether the index leaves the record out, as one of its columns is empty.
     *
     * @param  CopiedTable  $table
     * @param  array<string, mixed>  $record
     * @param  list<string>  $columns
     * @return bool
     */
    private static function isOpenIndex(CopiedTable $table, array $record, array $columns): bool
    {
        $hasEmpty = array_any($columns, static fn (string $column): bool => $record[$column] === null);

        return $hasEmpty && $table->leavesOutEmpty($columns);
    }

    /**
     * Whether the value names a record that has copies.
     */
    private function namesCopied(mixed $value): bool
    {
        return is_string($value) && isset($this->tableById[self::idIn($value)]);
    }

    /**
     * The id in the value, which can have the type of its record before it, such as task:01J....
     */
    private static function idIn(string $value): string
    {
        return preg_match('/^(?:[a-z_-]+:)?([0-9a-z]{26})$/', $value, $found) === 1 ? $found[1] : '';
    }

    /**
     * Writes the copies of the record in one statement.
     *
     * @param  CopiedTable  $table
     * @param  array<string, mixed>  $record
     * @param  CopyWay  $way
     * @param  int  $count
     */
    private function insertCopies(CopiedTable $table, array $record, CopyWay $way, int $count): void
    {
        $changed = $this->changedColumnsOf($table, $record, $way);
        $columns = array_keys($table->types);
        $values = [];

        // A key the database gives out itself is left to it.
        if (! is_string($record['id'] ?? '')) {
            $columns = array_values(array_diff($columns, ['id']));
        }

        foreach ($columns as $column) {
            $values[] = $this->valueOf($table, $record, $column, $way, in_array($column, $changed, true));
        }

        $names = implode(', ', array_map(static fn (string $column): string => "\"{$column}\"", $columns));
        $selected = implode(', ', $values);

        $this->connection->statement(
            "insert into \"{$table->name}\" ({$names})
             select {$selected} from generate_series(1, {$count}) as copies(number)",
        );
    }

    /**
     * What the column holds in a copy, as the statement writes it.
     *
     * @param  CopiedTable  $table
     * @param  array<string, mixed>  $record
     * @param  string  $column
     * @param  CopyWay  $way
     * @param  bool  $isChanged
     * @return string
     */
    private function valueOf(CopiedTable $table, array $record, string $column, CopyWay $way, bool $isChanged): string
    {
        $value = $record[$column];

        if ($value === null) {
            return 'null';
        }

        $written = is_bool($value) ? ($value ? 'true' : 'false') : $this->connection->getPdo()->quote((string) $value);

        // Those copied first are the newest, so the original stays at the top of its list.
        if ($table->isTime($column)) {
            return "{$written}::timestamptz - ".self::NUMBER." * interval '1 minute'";
        }

        if (! $isChanged) {
            return $written;
        }

        if ($table->isNumber($column)) {
            $highest = $this->connection->table($table->name)->max($column);

            return "{$highest} + ".self::NUMBER;
        }

        if ($column === 'id') {
            return self::copiedId($value, $way);
        }

        if ($this->namesCopied($value)) {
            $id = self::idIn($value);
            $type = substr($value, 0, -strlen($id));

            return "'{$type}' || ".self::copiedId($id, CopyWay::Apart);
        }

        $length = strlen((string) $value);
        $own = "{$written} || '{$way->value}' || ".self::NUMBER;
        $isTooLong = $length + 6 > ($table->lengths[$column] ?? PHP_INT_MAX);

        // A short code says which original it is of, as few letters are the same for many texts.
        if ($isTooLong && $length < 16) {
            $place = base_convert((string) array_search($record, $this->originals[$table->name], true), 10, 36);

            return "'{$way->value}{$place}' || lpad(to_hex(".self::NUMBER."), 3, '0')";
        }

        // A digest keeps its length.
        if ($length >= 40 || $isTooLong) {
            return "left(encode(sha256(convert_to({$own}, 'UTF8')), 'hex'), {$length})";
        }

        return $own;
    }

    /**
     * The id of a copy of the record, which keeps the part that holds its time.
     */
    private static function copiedId(string $id, CopyWay $way): string
    {
        $time = substr($id, 0, 10);

        return "'{$time}' || substr(md5('{$id}{$way->value}' || ".self::NUMBER.'), 1, 16)';
    }

    /**
     * Has each sequence of numbers go on after the highest one a copy got.
     */
    private function continueNumbers(): void
    {
        $sequences = $this->connection->select(<<<'SQL'
            select s.relname as sequence, t.relname as table, a.attname as column
            from pg_class s
            join pg_depend d on d.objid = s.oid and d.deptype in ('a', 'i') and d.classid = 'pg_class'::regclass
            join pg_class t on t.oid = d.refobjid
            join pg_attribute a on a.attrelid = t.oid and a.attnum = d.refobjsubid
            where s.relkind = 'S'
            SQL);

        foreach ($sequences as $found) {
            if (! isset($this->originals[$found->table])) {
                continue;
            }

            $this->connection->statement(
                "select setval(
                '\"{$found->sequence}\"',
                greatest(1, (select max(\"{$found->column}\") from \"{$found->table}\"))
            )",
            );
        }
    }
}
