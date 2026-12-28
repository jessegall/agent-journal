<?php

declare(strict_types=1);

namespace Tests\Engine\RequestLog\Queries;

use App\Engine\RequestLog\Queries\Jobs\ReportSlowQuery;
use App\Engine\RequestLog\Queries\SlowQueryReporter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SlowQueryReporter::class)]
final class SlowQueryReporterTest extends EngineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([ReportSlowQuery::class]);
    }

    public function test_a_slow_query_is_reported_with_its_time_and_without_its_values(): void
    {
        $this->follow(100);

        $this->runQuery('select * from "tasks"   where "id" = ?', 340.4);

        Bus::assertDispatched(
            ReportSlowQuery::class,
            static fn (ReportSlowQuery $job): bool => $job->found->sql === 'select * from "tasks" where "id" = ?'
                && $job->found->milliseconds === 340
                && $job->found->place === 'unknown',
        );
    }

    public function test_a_kind_is_reported_once_a_month_however_many_values_it_has(): void
    {
        $this->follow(100);

        $this->runQuery('select * from "tasks" where "id" in (?, ?)', 150);
        $this->runQuery('select * from "tasks" where "id" in (?, ?, ?, ?)', 900);
        $this->runQuery('insert into "links" ("from", "to") values (?, ?)', 150);
        $this->runQuery('insert into "links" ("from", "to") values (?, ?), (?, ?), (?, ?)', 150);

        Bus::assertDispatchedTimes(ReportSlowQuery::class, 2);

        $this->travel(31)->days();
        $this->runQuery('select * from "tasks" where "id" in (?)', 150);

        Bus::assertDispatchedTimes(ReportSlowQuery::class, 3);
    }

    public function test_a_quick_query_is_not_reported_and_reads_nothing(): void
    {
        $this->follow(100);

        $this->runQuery('select * from "tasks"', 99.9);

        Bus::assertNotDispatched(ReportSlowQuery::class);
    }

    public function test_nothing_is_followed_when_it_is_off(): void
    {
        $this->follow(0);

        $this->runQuery('select * from "tasks"', 5000);

        Bus::assertNotDispatched(ReportSlowQuery::class);
    }

    /**
     * Follows the queries from now on; one is slow from so many milliseconds.
     */
    private function follow(int $slowMilliseconds): void
    {
        new SlowQueryReporter($slowMilliseconds)->registerOn($this->app->make(Dispatcher::class));
    }

    /**
     * Has the database say it ran the query in this time.
     */
    private function runQuery(string $sql, float $milliseconds): void
    {
        $query = new QueryExecuted($sql, [], $milliseconds, DB::connection());

        $this->app->make(Dispatcher::class)->dispatch($query);
    }
}
