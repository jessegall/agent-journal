<?php

declare(strict_types=1);

namespace Tests\Support\QueryPlans;

use App\Engine\Domains\QueryCaller;
use App\Engine\Domains\QueryPlans\Enums\PlanFaultType;
use App\Engine\Domains\QueryPlans\PlanFault;
use App\Engine\Domains\QueryPlans\ReadQuery;
use App\Engine\Domains\QueryPlans\WholeTableReads;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;

/**
 * Explains each query a test ran, once per shape and all in one go after the test, and reports each table that grows and
 * is read without an index its condition can use.
 */
final class QueryPlanGuard
{
    /**
     * How often one text of a query is looked at in a test: a loop sends the same one hundreds of times.
     */
    private const int MOST_LOOKS = 25;

    /**
     * The faults of each query shape, which a process keeps: a shape is explained once.
     *
     * @var array<string, list<PlanFault>>
     */
    private static array $faultsByShape = [];

    /**
     * The queries the test sent, by their shape and the file that sent them.
     *
     * @var array<string, non-empty-array<string, QueryExecuted>>
     */
    private array $queries = [];

    /**
     * How often each text of a query was looked at.
     *
     * @var array<string, int>
     */
    private array $looks = [];

    /**
     * Keeps a query the code of the journal sent; what a test or a migration asks once is left out.
     */
    public function listen(QueryExecuted $query): void
    {
        $looks = $this->looks[$query->sql] ?? 0;

        if ($looks === self::MOST_LOOKS || ! self::isWatched($query)) {
            return;
        }

        $this->looks[$query->sql] = $looks + 1;

        if ((self::$faultsByShape[self::keyOf($query)] ?? null) === []) {
            return;
        }

        $file = QueryCaller::place()->map(static fn (string $place): string => Str::beforeLast($place, ':'));

        foreach ($file->filterNot(self::asksOnce(...)) as $caller) {
            $this->check($query, $caller);
        }
    }

    /**
     * Keeps a query the file sent, which is judged once the test is over.
     */
    public function check(QueryExecuted $query, string $file): void
    {
        $this->queries[self::keyOf($query)][$file] = $query;
    }

    /**
     * The faults of the queries seen so far, one line each.
     *
     * @return list<string>
     */
    public function failures(): array
    {
        self::judge(array_diff_key($this->queries, self::$faultsByShape));

        $failures = [];

        foreach ($this->queries as $key => $byFile) {
            foreach ($byFile as $file => $query) {
                array_push($failures, ...self::failuresOf($query, $file, self::$faultsByShape[$key]));
            }
        }

        return $failures;
    }

    /**
     * Notes the faults of the shapes of queries no test sent before: the plans of all of them are made in one go.
     *
     * @param  array<string, non-empty-array<string, QueryExecuted>>  $queries
     */
    private static function judge(array $queries): void
    {
        $byDatabase = [];

        foreach ($queries as $key => $byFile) {
            $query = array_first($byFile);

            $byDatabase[$query->connection->getDatabaseName()][$key] = $query;
        }

        foreach ($byDatabase as $ofDatabase) {
            $database = PlanConnection::beside(array_first($ofDatabase)->connection);
            $plans = $database->plansOf($ofDatabase);

            $faults = array_map(static fn (array $plan): array => self::faultsOfGrowing($database->faultsIn($plan)), $plans);

            self::$faultsByShape += $faults + array_fill_keys(array_keys($ofDatabase), []);
        }
    }

    /**
     * The faults on the tables that grow.
     *
     * @param  list<PlanFault>  $faults
     * @return list<PlanFault>
     */
    private static function faultsOfGrowing(array $faults): array
    {
        return array_values(array_filter(
            $faults,
            static fn (PlanFault $fault): bool => GrowingTables::includes($fault->table),
        ));
    }

    /**
     * What the faults say of the query the file sent, without those of a table the file may read whole.
     *
     * @param  QueryExecuted  $query
     * @param  string  $file
     * @param  list<PlanFault>  $faults
     * @return list<string>
     */
    private static function failuresOf(QueryExecuted $query, string $file, array $faults): array
    {
        $failures = [];

        foreach ($faults as $fault) {
            if (WholeTableReads::allows($file, $fault->table)) {
                continue;
            }

            $message = self::messageOf($fault, ReadQuery::shapeOf($query->sql));
            $failures[] = "{$file}: {$message} ".self::repairOf($fault);
        }

        return $failures;
    }

    /**
     * Whether the query is a read of the data a test writes, inside the transaction of the test.
     */
    private static function isWatched(QueryExecuted $query): bool
    {
        return ReadQuery::reads($query) && $query->connection->transactionLevel() > 0;
    }

    /**
     * The shape of the query with what of its values changes the plan: which are missing, and how long its lists are, to
     * the power of ten.
     */
    private static function keyOf(QueryExecuted $query): string
    {
        preg_match_all('/\?(?:,\s*\?)+/', $query->sql, $lists);

        $sizeOf = static fn (string $list): int => strlen((string) substr_count($list, '?'));
        $lengths = implode(',', array_map($sizeOf, $lists[0]));
        $missing = implode(',', array_keys($query->bindings, null, true));

        return ReadQuery::shapeOf($query->sql)."|{$missing}|{$lengths}";
    }

    /**
     * What the node of the fault reads and what it lacks, for the query that ran it.
     */
    private static function messageOf(PlanFault $fault, string $query): string
    {
        $index = $fault->index->getOrElse('');
        $reads = match ($fault->type) {
            PlanFaultType::Sequential => "{$fault->table} is read row by row",
            PlanFaultType::WithoutCondition => "{$fault->table} is read in the order of index {$index}, "
                .'with no condition the index can use',
            PlanFaultType::SkipsFirstColumn => "{$fault->table} is read through index {$index} past its first column",
        };

        return "{$reads}; its filter or condition is [{$fault->detail->getOrElse('')}]. Query: {$query}";
    }

    /**
     * What to do about the fault: repair the query, or say at its class why it reads the table whole.
     */
    private static function repairOf(PlanFault $fault): string
    {
        return 'Repair the query first, with an index or a narrower condition. Only when reading the whole table is right, '
            ."put #[ReadsWholeTable('why', ['{$fault->table}'])] on the class of that file; a class that reads records of "
            .'any kind names no table.';
    }

    /**
     * Whether the file belongs to a test, or to a migration, which runs once.
     */
    private static function asksOnce(string $file): bool
    {
        return Str::contains($file, ['/tests/', '/migrations/']);
    }
}
