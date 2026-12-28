<?php

declare(strict_types=1);

namespace Tests\Engine\RequestLog\Queries\Jobs;

use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use App\Engine\RequestLog\Queries\Jobs\ReportSlowQuery;
use Illuminate\Contracts\Events\Dispatcher;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportSlowQuery::class)]
final class ReportSlowQueryTest extends EngineTestCase
{
    public function test_a_slow_query_is_in_the_log_and_raised_once(): void
    {
        $this->recordEvents();

        $handler = new TestHandler();
        $found = new SlowQueryFound('every-task', 'select * from "tasks"', 340, 'domain/Tasks/src/Models/Task.php:12');

        new ReportSlowQuery($found)->handle(new Logger('test', [$handler]), $this->app->make(Dispatcher::class));

        $records = $handler->getRecords();

        $this->assertCount(1, $records);
        $this->assertStringContainsString($found->sql, $records[0]->message);
        $this->assertSame(['milliseconds' => 340, 'place' => $found->place], $records[0]->context);
        $this->assertRaisedTimes(SlowQueryFound::class, 1);
    }
}
