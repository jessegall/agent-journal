<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Override;
use stdClass;

/**
 * Reads how long work waits for a lock in the database that other work holds. Of that other work it shows the step and
 * the table, never the values.
 */
final readonly class BlockedGauge implements HealthGauge
{
    /**
     * How many seconds work may wait for a lock.
     */
    private const int LIMIT_SECONDS = 1;

    /**
     * What holds the locks others wait for, the one that is waited for longest first.
     */
    private const string HOLDERS = <<<'SQL'
        select holder.query,
            extract(epoch from clock_timestamp() - holder.xact_start) as seconds_held,
            max(extract(epoch from clock_timestamp() - coalesce(request.waitstart, waiting.query_start))) as seconds_waited,
            count(distinct waiting.pid) as waiting_count
        from pg_stat_activity as waiting
        join lateral unnest(pg_blocking_pids(waiting.pid)) as blocker (pid) on true
        join pg_stat_activity as holder on holder.pid = blocker.pid
        left join pg_locks as request on request.pid = waiting.pid and not request.granted
        where waiting.wait_event_type = 'Lock' and waiting.datname = current_database()
        group by holder.pid, holder.query, holder.xact_start
        order by seconds_waited desc
        limit 3
        SQL;

    /**
     * The step at the start of a query, and the first table after it.
     */
    private const string STEP = '/^\s*(select|insert|update|delete|alter|create|drop|truncate|vacuum|reindex|cluster)\b/i';

    private const string TABLE = '/\b(?:from|into|update|table|only)\s+"?([a-z_][a-z0-9_]*)"?/i';

    public function __construct(private ConnectionInterface $database) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $holders = $this->database->select(self::HOLDERS);

        $longest = (float) ($holders[0]->seconds_waited ?? 0);
        $causes = array_map(self::causeOf(...), array_values($holders));

        return new Some(new HealthReading(HealthMeasure::Blocked, $longest, self::LIMIT_SECONDS, $causes));
    }

    /**
     * What holds the lock: the table it works on, its step and how long it is busy.
     */
    private static function causeOf(stdClass $holder): HealthCauseData
    {
        $table = self::wordOf(self::TABLE, $holder->query)->getOrElse(__('core.engine.health.cause.database'));
        $step = self::wordOf(self::STEP, $holder->query)->map(Str::lower(...))->map(Str::ucfirst(...));
        $waited = HealthUnit::Seconds->write((float) $holder->seconds_waited);
        $held = HealthUnit::Seconds->write((float) $holder->seconds_held);

        return HealthCauseData::of($table, $waited, [
            __('core.engine.health.fact.step') => $step,
            __('core.engine.health.fact.busy') => $held,
            __('core.engine.health.fact.waiting') => (string) $holder->waiting_count,
        ]);
    }

    /**
     * The word of the query the pattern finds; none when it finds nothing.
     *
     * @param  string  $pattern
     * @param  string  $query
     * @return Option<string>
     */
    private static function wordOf(string $pattern, string $query): Option
    {
        preg_match($pattern, $query, $found);

        return Option::fromArraysValue($found, 1);
    }
}
