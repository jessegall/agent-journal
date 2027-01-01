<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Queries;

use App\Engine\Domains\QueryCaller;
use App\Engine\Options\Some;
use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use App\Engine\RequestLog\Queries\Jobs\ReportSlowQuery;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Container;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;

/**
 * Reports each kind of query that takes too long, once a day. The log of Postgres holds every one of them.
 */
final readonly class SlowQueryReporter
{
    /**
     * How many days a kind that was reported is not reported again.
     */
    private const int DAYS_BETWEEN = 1;

    /**
     * How many characters of a query are kept.
     */
    private const int SQL_LIMIT = 900;

    /**
     * @param  int  $slowMilliseconds  from how many milliseconds on a query is slow; 0 reports none
     */
    public function __construct(
        #[Config('journal.slow_query_milliseconds')]
        private int $slowMilliseconds,
    ) {}

    /**
     * Follows every query of this process from now on.
     */
    public function registerOn(Events\Dispatcher $events): void
    {
        if ($this->slowMilliseconds === 0) {
            return;
        }

        $events->listen(QueryExecuted::class, $this->note(...));
    }

    /**
     * Reports the query when it was slow. Nearly every query leaves at the first line.
     */
    private function note(QueryExecuted $query): void
    {
        if ($query->time < $this->slowMilliseconds || ! SlowQueryPlan::canExplain($query->sql)) {
            return;
        }

        // A report never stops what the query is for, as in the copy an extension is tried on, which has no Redis.
        rescue(fn () => $this->report($query), report: false);
    }

    /**
     * Sends the report when the kind of the query is new.
     */
    private function report(QueryExecuted $query): void
    {
        $container = Container::getInstance();
        $sql = self::shapeOf($query->sql);
        $type = hash('xxh128', $sql);
        $isNew = $container->make(Repository::class)->add("slow-query:{$type}", true, now()->addDays(self::DAYS_BETWEEN));

        if ($isNew) {
            $place = QueryCaller::place()->getOrElse('unknown');
            $found = new SlowQueryFound($type, Str::limit($sql, self::SQL_LIMIT), (int) round($query->time), $place);

            $container->make(Dispatcher::class)->dispatch(new ReportSlowQuery($found, new Some($query->sql)));
        }
    }

    /**
     * The query without how many values it was given, as that alone makes no other kind.
     */
    private static function shapeOf(string $sql): string
    {
        $shortLists = (string) preg_replace('/\?(\s*,\s*\?)+/', '?', $sql);

        return Str::squish((string) preg_replace('/(\(\?\))(\s*,\s*\(\?\))+/', '$1', $shortLists));
    }
}
