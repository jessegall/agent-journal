<?php

declare(strict_types=1);

namespace Tests\Support\QueryPlans;

use App\Engine\Domains\QueryPlans\PlanExplainer;
use App\Engine\Domains\QueryPlans\PlanFault;
use App\Engine\Domains\QueryPlans\PlanFaults;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use PDO;
use PDOException;

/**
 * Asks the database for the plans of queries on a connection of its own, so a test sees nothing of it: not in its
 * transaction and not in the queries it counts. Every table is planned as one that holds a million rows.
 */
final class PlanConnection
{
    /**
     * Has each empty table keep a page, which one that is planned as large needs. The rows are taken back, the pages stay.
     */
    private const string FILL_PAGES = <<<'SQL'
        do $fill$
        declare
            empty record;
        begin
            set local session_replication_role = replica;

            for empty in
                select c.relname,
                       string_agg(quote_ident(a.attname), ', ') as columns,
                       string_agg(
                           case
                               when t.typcategory = 'B' then 'false'
                               when t.typcategory = 'D' then 'now()'
                               when t.typcategory = 'N' then '0'
                               when t.typname in ('json', 'jsonb') or t.typcategory = 'A' then quote_literal('{}')
                               else quote_literal('0')
                           end,
                           ', '
                       ) as given
                from pg_class c
                join pg_attribute a on a.attrelid = c.oid and a.attnum > 0 and a.attnotnull and not a.attisdropped
                    and a.attgenerated = '' and a.attidentity = ''
                join pg_type t on t.oid = a.atttypid
                where c.relkind = 'r' and c.relnamespace = 'public'::regnamespace and pg_relation_size(c.oid) = 0
                group by c.relname
            loop
                begin
                    execute format('insert into %I (%s) values (%s)', empty.relname, empty.columns, empty.given);
                exception when others then
                    raise notice 'no page for %', empty.relname;
                end;
            end loop;
        end
        $fill$
        SQL;

    /**
     * Notes a million rows on the pages each of the tables has, which the planner takes for the size of the table.
     */
    private const string MAKE_LARGE = <<<'SQL'
        update pg_class set reltuples = 1000000, relpages = greatest(1, pg_relation_size(oid) / 8192)
        where relkind = 'r' and relnamespace = 'public'::regnamespace and relname in
        SQL;

    /**
     * Names the tables that have no page.
     */
    private const string WITHOUT_PAGE = <<<'SQL'
        select relname from pg_class
        where relkind = 'r' and relnamespace = 'public'::regnamespace and pg_relation_size(oid) = 0 and relname in
        SQL;

    /**
     * Takes away what the database counted of the values in the tables, so the plan never follows the rows of a test.
     */
    private const string FORGET_VALUES = <<<'SQL'
        delete from pg_statistic using pg_class
        where starelid = pg_class.oid and relnamespace = 'public'::regnamespace and relname in
        SQL;

    /**
     * Keeps PostgreSQL from replacing the synthetic statistics of the private planner tables.
     */
    private const string KEEP_STATISTICS = <<<'SQL'
        do $keep$
        declare
            relation record;
        begin
            for relation in
                select relname from pg_class where relkind = 'r' and relnamespace = 'public'::regnamespace
            loop
                execute format('alter table public.%I set (autovacuum_enabled = false)', relation.relname);
            end loop;
        end
        $keep$
        SQL;

    /**
     * How often the plan is asked for when something else holds a row of the catalogue.
     */
    private const int ATTEMPTS = 5;

    private const string LOCK_NOT_AVAILABLE = '55P03';

    /**
     * The connections, by the database they are to, which a process keeps.
     *
     * @var array<string, self>
     */
    private static array $kept = [];

    /**
     * @var array<string, self>
     */
    private static array $prepared = [];

    /**
     * @var array<string, true>
     */
    private static array $unavailable = [];

    /**
     * The tables that were given a page, which they keep until the database cleans them up, and those that cannot have one.
     *
     * @var array<string, bool>
     */
    private static array $filled = [];

    private readonly PlanExplainer $explainer;

    private function __construct(private readonly PDO $pdo, private readonly bool $sized = false)
    {
        $this->explainer = new PlanExplainer($pdo);
    }

    /**
     * The connection to the database the test uses.
     */
    public static function beside(Connection $connection): self
    {
        $database = $connection->getDatabaseName();

        if (isset(self::$prepared[$database])) {
            return self::$prepared[$database];
        }

        if (! array_key_exists($database, self::$kept) || ! self::$kept[$database]->isOpen()) {
            self::$kept[$database] = new self(self::connect($connection));
        }

        return self::$kept[$database];
    }

    /**
     * Prepares a private copy of the clean schema with large-table statistics for every query batch in this process.
     *
     * @param  Connection  $connection
     * @param  string  $clean  the database that holds the clean schema; that of the connection when left out
     */
    public static function prepare(Connection $connection, string $clean = ''): void
    {
        $database = $connection->getDatabaseName();

        if (isset(self::$prepared[$database]) || isset(self::$unavailable[$database])) {
            return;
        }

        $source = str_replace('"', '""', $clean === '' ? $database : $clean);
        $suffix = bin2hex(random_bytes(6));
        $copy = "journal_plan_test_{$suffix}";
        $server = self::connect($connection, 'postgres');

        $connection->disconnect();

        try {
            $server->exec("create database \"{$copy}\" template \"{$source}\"");
        } catch (PDOException $failure) {
            if ($failure->getCode() !== '55006' && $failure->getCode() !== self::LOCK_NOT_AVAILABLE) {
                throw $failure;
            }

            self::$unavailable[$database] = true;

            return;
        }

        register_shutdown_function(static fn () => $server->exec("drop database \"{$copy}\" with (force)"));

        $planner = self::connect($connection, $copy);

        self::sizeTables($planner);

        self::$prepared[$database] = new self($planner, sized: true);
    }

    /**
     * Gives the private planner database large-table statistics without changing the schema used by tests.
     */
    private static function sizeTables(PDO $planner): void
    {
        $planner->exec(self::KEEP_STATISTICS);

        $planner->beginTransaction();

        try {
            $planner->exec(self::FILL_PAGES);
        } finally {
            $planner->rollBack();
        }

        $tables = "(select relname from pg_class where relkind = 'r' and relnamespace = 'public'::regnamespace)";

        $planner->exec(self::MAKE_LARGE.' '.$tables);
        $planner->exec(self::FORGET_VALUES.' '.$tables);
    }

    /**
     * Whether the database still has the connection: it ends one that was left in the middle of a transaction.
     */
    private function isOpen(): bool
    {
        try {
            return $this->pdo->query('select true')->fetchColumn();
        } catch (PDOException) {
            return false;
        }
    }

    /**
     * The plan of each query with its values, by its key, all made in one go; one the database cannot plan here is left
     * out, such as one of a table that only the transaction of the test has. None at all while the test holds a table.
     *
     * @param  array<string, QueryExecuted>  $queries
     * @return array<string, array<string, mixed>>
     */
    public function plansOf(array $queries): array
    {
        if ($this->sized) {
            $plans = [];

            foreach ($queries as $key => $query) {
                foreach ($this->findPlanOf($query) as $plan) {
                    $plans[$key] = $plan;
                }
            }

            return $plans;
        }

        $plans = array_filter(array_map($this->findPlanOf(...), $queries), static fn (Option $plan): bool => $plan->isDefined());
        $tables = [];

        foreach ($plans as $plan) {
            array_push($tables, ...PlanFaults::tableNamesIn($plan->get()));
        }

        $tables = array_values(array_unique($tables));

        if (! $this->canFillPagesOf($tables)) {
            return [];
        }

        return $this->largePlansOf(array_intersect_key($queries, $plans), $tables);
    }

    /**
     * The plan of the query on the tables as they are.
     *
     * @param  QueryExecuted  $query
     * @return Option<array<string, mixed>>
     */
    private function findPlanOf(QueryExecuted $query): Option
    {
        try {
            return new Some($this->planOf($query));
        } catch (PDOException) {
            return new None();
        }
    }

    /**
     * The plan of the query with its values.
     *
     * @param  QueryExecuted  $query
     * @return array<string, mixed>
     */
    private function planOf(QueryExecuted $query): array
    {
        return $this->explainer->planOf($query->connection, $query->sql, $query->bindings);
    }

    /**
     * The reads without an index in the plan.
     *
     * @param  array<string, mixed>  $plan
     * @return list<PlanFault>
     */
    public function faultsIn(array $plan): array
    {
        return $this->explainer->faultsIn($plan);
    }

    /**
     * The plan of each query once the tables are taken for large ones; none at all while something else holds them.
     *
     * @param  array<string, QueryExecuted>  $queries
     * @param  list<string>  $tables
     * @return array<string, array<string, mixed>>
     */
    private function largePlansOf(array $queries, array $tables): array
    {
        foreach (range(1, self::ATTEMPTS) as $attempt) {
            try {
                return $this->withLargeTables($tables, fn (): array => array_map($this->planOf(...), $queries));
            } catch (PDOException $refusal) {
                if ($refusal->getCode() !== self::LOCK_NOT_AVAILABLE || $attempt === self::ATTEMPTS) {
                    break;
                }
            }
        }

        return [];
    }

    /**
     * Gives every table a page, once one of these was not seen before: an empty table is planned as empty. Not while the
     * test holds a table, as one that changes its columns does.
     *
     * @param  list<string>  $tables
     * @return bool
     */
    private function canFillPagesOf(array $tables): bool
    {
        try {
            $this->fillPagesOf($tables);
        } catch (PDOException $refusal) {
            if ($refusal->getCode() !== self::LOCK_NOT_AVAILABLE) {
                throw $refusal;
            }

            return false;
        }

        return true;
    }

    /**
     * Gives every empty table a page, unless each of these has one already or cannot have one.
     *
     * @param  list<string>  $tables
     */
    private function fillPagesOf(array $tables): void
    {
        $fillable = array_filter($tables, static fn (string $table): bool => self::$filled[$table] ?? true);

        if (array_diff_key(array_flip($fillable), self::$filled) === [] && $this->emptyAmong($fillable) === []) {
            return;
        }

        $this->pdo->beginTransaction();

        try {
            $this->pdo->exec(self::FILL_PAGES);
        } finally {
            $this->pdo->rollBack();
        }

        $empty = $this->emptyAmong($tables);

        foreach ($tables as $table) {
            self::$filled[$table] = ! in_array($table, $empty, true);
        }
    }

    /**
     * Those of the tables without a page: the database takes the page of an empty table back when it cleans up.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function emptyAmong(array $tables): array
    {
        if ($tables === []) {
            return [];
        }

        $names = implode(', ', array_map($this->pdo->quote(...), $tables));

        return $this->pdo->query(self::WITHOUT_PAGE." ({$names})")->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * What the work gives while the planner takes the tables for large ones, which no other connection sees.
     *
     * @param  list<string>  $tables
     * @param  Closure(): array<string, array<string, mixed>>  $work
     * @return array<string, array<string, mixed>>
     */
    private function withLargeTables(array $tables, Closure $work): array
    {
        if ($tables === []) {
            return $work();
        }

        $names = implode(', ', array_map($this->pdo->quote(...), $tables));

        $this->pdo->beginTransaction();

        try {
            $this->pdo->exec(self::MAKE_LARGE." ({$names})");
            $this->pdo->exec(self::FORGET_VALUES." ({$names})");

            return $work();
        } finally {
            $this->pdo->rollBack();
        }
    }

    /**
     * A connection as the test has it, that never waits for what a test holds. A test that runs out of time can end the
     * check halfway: the database then takes back what it did, so nothing waits for that.
     */
    private static function connect(Connection $connection, string $database = ''): PDO
    {
        $settings = $connection->getConfig();
        $database = $database === '' ? $connection->getDatabaseName() : $database;
        $address = "pgsql:host={$settings['host']};port={$settings['port']};dbname={$database}";

        $pdo = new PDO($address, $settings['username'], $settings['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $pdo->exec("set lock_timeout = '100ms'; set idle_in_transaction_session_timeout = '500ms'");
        $pdo->exec('set enable_seqscan = off; set jit = off; set client_min_messages = error');

        return $pdo;
    }
}
