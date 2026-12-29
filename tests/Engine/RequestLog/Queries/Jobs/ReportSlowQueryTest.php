<?php

declare(strict_types=1);

namespace Tests\Engine\RequestLog\Queries\Jobs;

use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use App\Engine\RequestLog\Queries\Jobs\ReportSlowQuery;
use App\Engine\RequestLog\Queries\SlowQueryPlan;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportSlowQuery::class)]
final class ReportSlowQueryTest extends EngineTestCase
{
    public function test_a_slow_query_is_in_the_log_and_raised_once(): void
    {
        $this->recordEvents();

        $handler = new TestHandler();
        $found = new SlowQueryFound(
            'every-row',
            'select * from generate_series(1, 20000)',
            340,
            'domain/Tasks/src/Models/Task.php:12',
        );
        $this->report($found, $handler);

        $records = $handler->getRecords();

        $this->assertCount(1, $records);
        $this->assertStringContainsString($found->sql, $records[0]->message);
        $this->assertSame(['milliseconds' => 340, 'place' => $found->place], $records[0]->context);
        $this->assertRaisedTimes(SlowQueryFound::class, 1);
    }

    public function test_a_slow_read_with_values_left_out_is_planned_too(): void
    {
        $handler = new TestHandler();
        $sql = 'select * from generate_series(1, 20000) as "number" where "number" > ? and "number" <> ?';
        $this->report(new SlowQueryFound('with-values', $sql, 340, 'unknown'), $handler);

        $this->assertCount(1, $handler->getRecords());
    }

    #[TestWith(['select * from "actors" where "actors"."id" = ? limit 1'])]
    #[TestWith(['select * from "terminal_chats" where 0 = 1'])]
    #[TestWith(['select * from "actors" where "id" = ?; select 1'])]
    public function test_a_slow_read_that_plans_little_work_does_not_send_a_notice(string $sql): void
    {
        $this->recordEvents();

        $handler = new TestHandler();
        $found = new SlowQueryFound('cheap-query', $sql, 340, 'unknown');
        $this->report($found, $handler);

        $this->assertSame([], $handler->getRecords());
        $this->assertNotRaised(SlowQueryFound::class);
    }

    /**
     * Checks the statement against PostgreSQL without executing it or binding the original values.
     */
    private function report(SlowQueryFound $found, TestHandler $handler): void
    {
        $log = new Logger('test', [$handler]);
        $events = $this->app->make(Dispatcher::class);
        $database = $this->app->make(ConnectionInterface::class);
        $plan = $this->app->make(SlowQueryPlan::class);

        new ReportSlowQuery($found)->handle($log, $events, $database, $plan);
    }
}
