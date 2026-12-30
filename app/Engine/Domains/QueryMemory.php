<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * The answers of the database while one page is read or one transaction runs, so the same question is sent once. A write
 * lets go of every answer it can change.
 */
#[Scoped]
final class QueryMemory
{
    /**
     * How many rows are kept at most; the answers begin anew once there would be more.
     */
    public const int MOST_RECORDS = 1000;

    /**
     * What one answer that is kept takes of those at most.
     */
    private const int MOST_OF_ONE = 50;

    /**
     * How a statement begins that only reads.
     */
    private const array READS = ['select ', '('];

    /**
     * What a query holds that does something, or that gives another answer each time.
     */
    private const array UNSTEADY = ['clock_timestamp(', 'pg_', 'random('];

    /**
     * The statements that change the rows of one table and nothing else.
     */
    private const string CHANGES_ONE_TABLE = '/^(?:insert into|update) "(\w+)"/';

    /**
     * The statements that add rows to one table and change none.
     */
    private const string ADDS_ROWS = '/^insert into "\w+"(?!.* on conflict .* do update )/s';

    /**
     * A query that gives whole rows of one table.
     */
    private const string WHOLE_ROWS = '/^select \* from "(\w+)" (?:where|order by|limit) /';

    /**
     * A query for whole rows by their ids and nothing else.
     */
    private const string ROWS_BY_ID = '/^select \* from "(\w+)" where "\1"\."id" (?:= \? limit 1|in \(\?(?:, \?)*\)(?: order by "id" asc)?)$/';

    private bool $isKept = false;

    /**
     * The rows of each answer, by the query and then by its values.
     *
     * @var array<string, array<string, array<array-key, object>>>
     */
    private array $answers = [];

    /**
     * The whole rows that were read, by their table and id.
     *
     * @var array<string, array<string, object>>
     */
    private array $rows = [];

    /**
     * How many rows are kept, and one more for each answer.
     */
    private int $size = 0;

    private int $changes = 0;

    /**
     * Keeps the answers while the work runs, which begins without any. Work inside other work leaves none behind for it.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function during(Closure $work): mixed
    {
        $wasKept = $this->isKept;

        $this->empty();

        $this->isKept = true;

        try {
            return $work();
        } finally {
            $this->isKept = $wasKept;

            $this->empty();
        }
    }

    /**
     * The rows of an earlier answer to the query, or those with the ids it asks for; none when it has to be sent.
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings  as they go to the database
     * @return Option<array<array-key, object>>
     */
    public function recall(string $query, array $bindings): Option
    {
        if (! $this->isKept) {
            return new None();
        }

        $values = serialize($bindings);

        // An answer without rows is one too.
        foreach (Option::given($this->answers[$query][$values] ?? null) as $rows) {
            return new Some(self::copiesOf($rows));
        }

        return self::tableOf($query, self::ROWS_BY_ID)
            ->flatMap($this->rowsWithIds(?, $bindings));
    }

    /**
     * Keeps what the database answered to the query, and its rows by their id when the query gives whole ones. A long
     * answer is not kept, nor one that nobody may count on.
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings
     * @param  array<array-key, object>  $records
     */
    public function keep(string $query, array $bindings, array $records): void
    {
        $size = count($records) + 1;

        if (! $this->isKept || $size > self::MOST_OF_ONE || ! self::isSteady($query)) {
            return;
        }

        if ($this->size + $size > self::MOST_RECORDS) {
            $this->empty();
        }

        $kept = self::copiesOf($records);

        $this->size += $size;

        $this->answers[$query][serialize($bindings)] = $kept;

        foreach (self::tableOf($query, self::WHOLE_ROWS) as $table) {
            $this->keepRows($table, $kept);
        }
    }

    /**
     * Lets go of the answers the statement can change: those that name the one table it writes to, and every answer for
     * one that can reach other tables, as a delete does. A statement that only reads changes none.
     */
    public function noteStatement(string $statement): void
    {
        if (Str::startsWith($statement, self::READS)) {
            return;
        }

        $changed = self::tableOf($statement, self::CHANGES_ONE_TABLE);

        if ($changed->isEmpty()) {
            $this->forget();

            return;
        }

        foreach ($changed as $table) {
            $this->forgetTable($table, addsRows: Str::isMatch(self::ADDS_ROWS, $statement));
        }
    }

    /**
     * Lets go of every answer, as anything in the database can have changed.
     */
    public function forget(): void
    {
        $this->changes++;

        $this->empty();
    }

    /**
     * How often something was written or taken back, for whoever keeps what was worked out from the answers.
     */
    public function changes(): int
    {
        return $this->changes;
    }

    /**
     * The whole rows with these ids, the lowest id first; none unless every one of them is kept.
     *
     * @param  string  $table
     * @param  array<array-key, mixed>  $ids
     * @return Option<list<object>>
     */
    private function rowsWithIds(string $table, array $ids): Option
    {
        if (! isset($this->rows[$table])) {
            return new None();
        }

        $asked = array_flip(array_filter($ids, is_string(...)));
        $found = array_intersect_key($this->rows[$table], $asked);

        if (count($found) < count(array_unique($ids))) {
            return new None();
        }

        ksort($found);

        return new Some(array_values(self::copiesOf($found)));
    }

    /**
     * Keeps the whole rows of the table by their id.
     *
     * @param  string  $table
     * @param  array<array-key, object>  $rows
     */
    private function keepRows(string $table, array $rows): void
    {
        foreach ($rows as $row) {
            if (isset($row->id)) {
                $this->rows[$table][$row->id] = $row;
            }
        }
    }

    /**
     * Lets go of the answers that name the table, and of its rows unless the write only added some.
     */
    private function forgetTable(string $table, bool $addsRows): void
    {
        $this->changes++;

        if (! $addsRows) {
            unset($this->rows[$table]);
        }

        $this->answers = Arr::reject(
            $this->answers,
            static fn (array $answers, string $query): bool => str_contains($query, $table),
        );
    }

    /**
     * Keeps nothing any more, though nothing was written.
     */
    private function empty(): void
    {
        $this->answers = [];
        $this->rows = [];
        $this->size = 0;
    }

    /**
     * The rows once more, so a change one reader makes to a row stays with it.
     *
     * @param  array<array-key, object>  $records
     * @return array<array-key, object>
     */
    private static function copiesOf(array $records): array
    {
        return array_map(static fn (object $record): object => clone $record, $records);
    }

    /**
     * The table a statement of this form is about; none for one of another form.
     *
     * @param  string  $statement
     * @param  string  $form
     * @return Option<string>
     */
    private static function tableOf(string $statement, string $form): Option
    {
        return Option::fromValue(Str::match($form, $statement));
    }

    /**
     * Whether the query reads rows and nothing else, so only a write changes its answer.
     */
    private static function isSteady(string $query): bool
    {
        return str_starts_with($query, 'select ')
            && str_contains($query, ' from "')
            && ! Str::contains($query, self::UNSTEADY);
    }
}
