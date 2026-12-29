<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Domains\Events\QueryRemembered;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Counts what a piece of work reads from the database, for a test that proves it reads no more than it uses.
 */
trait CountsDatabaseQueries
{
    /**
     * The queries of the work that name the table, in their order, also those that are answered from memory: what the
     * work asks twice is counted twice.
     *
     * @param  string  $table
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function queriesOn(string $table, Closure $work): array
    {
        $queries = [];
        $isCounting = true;

        self::listenToQuestions(static function (string $sql) use (&$queries, &$isCounting, $table): void {
            if ($isCounting && str_contains($sql, "\"{$table}\"")) {
                $queries[] = $sql;
            }
        });

        $work();

        $isCounting = false;

        return $queries;
    }

    /**
     * Every query of the work, in their order, also those that are answered from memory.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function questionsOf(Closure $work): array
    {
        $queries = [];
        $isCounting = true;

        self::listenToQuestions(static function (string $sql) use (&$queries, &$isCounting): void {
            if ($isCounting) {
                $queries[] = $sql;
            }
        });

        $work();

        $isCounting = false;

        return $queries;
    }

    /**
     * The table each query of the work names first, in their order; the query itself for one that names none.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function tablesAskedBy(Closure $work): array
    {
        $tables = [];
        $isCounting = true;

        self::listenToQuestions(static function (string $sql) use (&$tables, &$isCounting): void {
            if ($isCounting) {
                preg_match('/(?:from|into|update) "(\w+)"/', $sql, $table);

                $tables[] = $table[1] ?? $sql;
            }
        });

        $work();

        $isCounting = false;

        return $tables;
    }

    /**
     * Gives the listener each query that is asked from now on, whether the database or the memory answers it.
     *
     * @param  Closure(string): void  $listener
     */
    private static function listenToQuestions(Closure $listener): void
    {
        DB::listen(static fn (QueryExecuted $query) => $listener($query->sql));

        Event::listen(static fn (QueryRemembered $query) => $listener($query->sql));
    }

    /**
     * How many rows of the table the work reads, going through its indexes as it does in a table that holds many.
     *
     * @param  string  $table
     * @param  Closure(): mixed  $work
     * @return int
     */
    private function recordsReadFrom(string $table, Closure $work): int
    {
        self::pretendToHoldMany($table);

        DB::statement('set local enable_seqscan = off');

        $before = self::recordsReadSoFarFrom($table);

        $work();

        $read = self::recordsReadSoFarFrom($table) - $before;

        DB::statement('set local enable_seqscan = on');

        return $read;
    }

    /**
     * Has the database plan as for a table with a million rows, until the test ends. For the few a test writes any index
     * is as good, so it would take another one each time.
     */
    private static function pretendToHoldMany(string $table): void
    {
        DB::update('update pg_class set reltuples = 1000000, relpages = 1 where oid = ?::regclass', [$table]);
    }

    /**
     * The rows of the table read since the transaction of the test began.
     */
    private static function recordsReadSoFarFrom(string $table): int
    {
        $query = 'select seq_tup_read + coalesce(idx_tup_fetch, 0) from pg_stat_xact_user_tables where relname = ?';

        return (int) DB::scalar($query, [$table]);
    }
}
