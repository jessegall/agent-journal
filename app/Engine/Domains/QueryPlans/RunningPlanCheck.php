<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryPlans\Contracts\SendingFile;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connectors\PostgresConnector;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;
use JsonException;
use PDOException;
use Psr\Log\LoggerInterface;

/**
 * While the switch of the query limit is on, explains each kind of query on a large table once, after the answer, and
 * names in the system log each one that reads such a table without an index.
 */
#[Singleton]
final class RunningPlanCheck
{
    /**
     * A table with more rows than this is judged: Postgres reads fewer in a few milliseconds, and often picks that
     * over an index by its own choice.
     */
    public const int LEAST_ROWS = 10000;

    /**
     * For how long the names of the large tables are kept, and a query a process saw is not looked at again.
     */
    private const int SECONDS_KEPT = 3600;

    /**
     * How many queries a process remembers before it starts over, as lists of values make ever new ones.
     */
    private const int MOST_REMEMBERED = 5000;

    /**
     * For how many days a kind that was explained is not explained again.
     */
    private const int DAYS_KEPT = 365;

    /**
     * How many characters of a query's shape go in the log.
     */
    private const int SHAPE_LIMIT = 900;

    /**
     * How long the connection of its own waits for a lock and for an answer.
     */
    private const string WAITS_FOR_NOTHING = <<<'SQL'
        set lock_timeout = '100ms'; set statement_timeout = '500ms'; set jit = off
        SQL;

    private bool $isOn = false;

    private bool $isListening = false;

    /**
     * The queries this process saw of late, as they were sent.
     *
     * @var array<string, true>
     */
    private array $seenQueries = [];

    /**
     * The shapes this process saw of late.
     *
     * @var array<string, true>
     */
    private array $seenShapes = [];

    /**
     * When the process forgets what it saw, in seconds of the clock.
     */
    private int $forgetsAt = 0;

    /**
     * The queries that wait to be explained, by their kind.
     *
     * @var array<string, PendingLook>
     */
    private array $pending = [];

    public function __construct(
        private readonly Dispatcher $events,
        private readonly SendingFile $sender,
    ) {}

    /**
     * Follows the queries of this process while the switch is on; a process that never saw it on follows none.
     */
    public function heed(bool $isOn): void
    {
        $this->isOn = $isOn;

        if ($isOn && ! $this->isListening) {
            $this->isListening = true;

            $this->events->listen(QueryExecuted::class, $this->note(...));
        }
    }

    /**
     * Keeps a query of a new shape that the journal's own code sent for after the answer; what a test or a migration
     * asks is left out.
     */
    public function note(QueryExecuted $query): void
    {
        if (! $this->isOn || ! $this->isNewQuery($query->sql) || ! ReadQuery::reads($query)) {
            return;
        }

        $shape = ReadQuery::shapeOf($query->sql);

        if (isset($this->seenShapes[$shape])) {
            return;
        }

        $this->seenShapes[$shape] = true;

        foreach ($this->sender->current() as $file) {
            if (! Str::contains($file, ['/tests/', '/migrations/'])) {
                $this->keep($query, $shape, $file);
            }
        }
    }

    /**
     * Whether the process did not see the query of late; from now on it has.
     */
    private function isNewQuery(string $sql): bool
    {
        $now = time();

        if ($now >= $this->forgetsAt) {
            $this->seenQueries = [];
            $this->seenShapes = [];
            $this->forgetsAt = $now + self::SECONDS_KEPT;
        }

        if (isset($this->seenQueries[$sql])) {
            return false;
        }

        if (count($this->seenQueries) >= self::MOST_REMEMBERED) {
            $this->seenQueries = [];
        }

        $this->seenQueries[$sql] = true;

        return true;
    }

    /**
     * Has the query explained after the answer.
     */
    private function keep(QueryExecuted $query, string $shape, string $file): void
    {
        $kind = hash('xxh128', $shape);

        $this->pending[$kind] = new PendingLook($query->connection, $query->sql, $query->bindings, $file);

        defer($this->look(...), 'query-plans', always: true);
    }

    /**
     * Explains the queries that wait, each kind once for the whole journal. When the database cannot answer, nothing is
     * logged, and a process tries the kind again after a while.
     */
    public function look(): void
    {
        $pending = $this->pending;

        $this->pending = [];

        $cache = Container::getInstance()->make(Repository::class);
        $explainers = [];

        foreach ($pending as $kind => $query) {
            $claim = "query-plans:kind:{$kind}";

            try {
                $this->lookAt($query, $claim, $cache, $explainers);
            } catch (PDOException|JsonException) {
                $cache->forget($claim);
            }
        }
    }

    /**
     * Explains the query and logs its faults, when it reads a large table and no one explained its kind before.
     *
     * @param  PendingLook  $query
     * @param  string  $claim  the key in the cache that says the kind was explained
     * @param  Repository  $cache
     * @param  array<string, PlanExplainer>  $explainers  the ones opened so far, by their database
     *
     * @throws PDOException|JsonException
     */
    private function lookAt(PendingLook $query, string $claim, Repository $cache, array &$explainers): void
    {
        $database = $query->connection->getDatabaseName();
        $largeKey = "query-plans:large-tables:{$database}";
        $large = $cache->get($largeKey);

        if ($large === null) {
            $explainers[$database] ??= self::explainerBeside($query);

            $large = $explainers[$database]->tablesAbove(self::LEAST_ROWS);

            $cache->put($largeKey, $large, self::SECONDS_KEPT);
        }

        if (! self::namesOne($query->sql, $large)) {
            return;
        }

        $keptUntil = now()->addDays(self::DAYS_KEPT);

        if (! $cache->add($claim, true, $keptUntil)) {
            return;
        }

        $explainers[$database] ??= self::explainerBeside($query);

        $plan = $explainers[$database]->planOf($query->connection, $query->sql, $query->bindings);
        $faults = [];

        foreach ($explainers[$database]->faultsIn($plan) as $fault) {
            if (in_array($fault->table, $large, true) && ! WholeTableReads::allows($query->file, $fault->table)) {
                $faults["{$fault->table} {$fault->type->value}"] = "{$fault->table} ({$fault->type->value})";
            }
        }

        if ($faults !== []) {
            $this->report($faults, $query);
        }
    }

    /**
     * Writes the one line of a kind of query: what it reads, how, from where and its shape.
     *
     * @param  array<string, string>  $faults
     * @param  PendingLook  $query
     */
    private function report(array $faults, PendingLook $query): void
    {
        $masked = ReadQuery::maskedShapeOf($query->sql);
        $shape = Str::limit($masked, self::SHAPE_LIMIT);
        $read = implode(', ', $faults);
        $log = Container::getInstance()->make(LoggerInterface::class);

        $log->warning("Query reads a large table without an index: {$read} from {$query->file}", ['query' => $shape]);
    }

    /**
     * Whether the query names one of the tables.
     *
     * @param  string  $sql
     * @param  list<string>  $tables
     * @return bool
     */
    private static function namesOne(string $sql, array $tables): bool
    {
        $names = implode('|', array_map(preg_quote(...), $tables));

        return $tables !== [] && preg_match("/\b(?:{$names})\b/", $sql) === 1;
    }

    /**
     * An explainer on a connection of its own to the database of the query.
     *
     * @param  PendingLook  $query
     * @return PlanExplainer
     *
     * @throws PDOException
     */
    private static function explainerBeside(PendingLook $query): PlanExplainer
    {
        $settings = [
            ...$query->connection->getConfig(),
            'database' => $query->connection->getDatabaseName(),
        ];

        $pdo = new PostgresConnector()->connect($settings);

        $pdo->exec(self::WAITS_FOR_NOTHING);

        return new PlanExplainer($pdo);
    }
}
