<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * Counts the rows the database reads for a query, for a test that proves a find reads about as many as it gives.
 */
trait CountsRowsRead
{
    /**
     * The rows the query reads from every table, those it left out after reading them included.
     *
     * @param  list<mixed>  $bindings
     */
    private function rowsReadBy(string $sql, array $bindings): int
    {
        $explained = DB::selectOne("explain (analyze, buffers, format json) {$sql}", $bindings);

        return $this->rowsReadIn(json_decode($explained->{'QUERY PLAN'}, associative: true)[0]['Plan']);
    }

    /**
     * The rows of tables the step of a query plan and its steps below read.
     *
     * @param  array<string, mixed>  $step
     */
    private function rowsReadIn(array $step): int
    {
        $below = array_sum(array_map($this->rowsReadIn(...), $step['Plans'] ?? []));

        if (! isset($step['Relation Name'])) {
            return $below;
        }

        $rows = $step['Actual Rows'] + ($step['Rows Removed by Filter'] ?? 0);
        $rows += $step['Rows Removed by Index Recheck'] ?? 0;

        return $below + (int) ($rows * $step['Actual Loops']);
    }
}
