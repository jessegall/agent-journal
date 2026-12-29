<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Options\Option;
use Illuminate\Database\Connection;
use JsonException;
use PDO;

/**
 * Asks the database for the plan of a query, without running it, and finds the reads without an index in it.
 */
final readonly class PlanExplainer
{
    /**
     * The table of an index, whether it is partial, and its first column.
     */
    private const string INDEX_FACTS = <<<'SQL'
        select tbl.relname as table_name,
               case when i.indpred is null then 0 else 1 end as partial,
               (select a.attname from pg_attribute a where a.attrelid = i.indrelid and a.attnum = i.indkey[0]) as first_column,
               (select coalesce(json_agg(distinct a.attname), '[]')
                from pg_index other
                join pg_attribute a on a.attrelid = other.indrelid and a.attnum = other.indkey[0]
                where other.indrelid = i.indrelid and other.indexrelid <> i.indexrelid
                  and other.indpred is null) as other_first_columns,
               (select coalesce(json_agg(distinct a.attname), '[]')
                from pg_index other
                join pg_attribute a on a.attrelid = other.indrelid and a.attnum = other.indkey[0]
                where other.indrelid = i.indrelid and other.indisunique and other.indnkeyatts = 1
                  and other.indpred is null) as unique_columns
        from pg_index i
        join pg_class idx on idx.oid = i.indexrelid
        join pg_class tbl on tbl.oid = i.indrelid
        where idx.relname = ?
        SQL;

    /**
     * The tables with more rows than the number given, as the database last counted them.
     */
    private const string TABLES_ABOVE = <<<'SQL'
        select relname from pg_class
        where relkind in ('r', 'p') and relnamespace = 'public'::regnamespace and reltuples > ?
        SQL;

    /**
     * What goes before a query to get its plan.
     */
    private const string EXPLAIN_QUERY = 'explain (format json, verbose) ';

    public function __construct(private PDO $pdo) {}

    /**
     * The plan of the query with its values, as the database makes it now.
     *
     * @param  Connection  $connection
     * @param  string  $sql
     * @param  array<array-key, mixed>  $bindings
     * @return array<string, mixed>
     *
     * @throws JsonException
     */
    public function planOf(Connection $connection, string $sql, array $bindings): array
    {
        $statement = $this->pdo->prepare(self::EXPLAIN_QUERY.$sql);

        $connection->bindValues($statement, $connection->prepareBindings($bindings));

        $statement->execute();

        return json_decode((string) $statement->fetchColumn(), true, flags: JSON_THROW_ON_ERROR)[0]['Plan'];
    }

    /**
     * The reads without an index in the plan.
     *
     * @param  array<string, mixed>  $plan
     * @return list<PlanFault>
     */
    public function faultsIn(array $plan): array
    {
        return PlanFaults::of($plan, $this->factsOf(PlanFaults::indexNamesIn($plan)));
    }

    /**
     * The names of the tables with more rows than this.
     *
     * @param  int  $rows
     * @return list<string>
     */
    public function tablesAbove(int $rows): array
    {
        $statement = $this->pdo->prepare(self::TABLES_ABOVE);

        $statement->execute([$rows]);

        return array_values($statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * What the database says of each of the indexes, by name; one it does not know is left out.
     *
     * @param  list<string>  $names
     * @return array<string, IndexFact>
     */
    private function factsOf(array $names): array
    {
        $facts = [];

        foreach ($names as $name) {
            $statement = $this->pdo->prepare(self::INDEX_FACTS);

            $statement->execute([$name]);

            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $facts[$name] = new IndexFact(
                    $row['table_name'],
                    (bool) $row['partial'],
                    json_decode((string) $row['other_first_columns'], true, flags: JSON_THROW_ON_ERROR),
                    json_decode((string) $row['unique_columns'], true, flags: JSON_THROW_ON_ERROR),
                    Option::fromValue($row['first_column']),
                );
            }
        }

        return $facts;
    }
}
