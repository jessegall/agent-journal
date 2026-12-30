<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use Domain\Core\Agents\Events\SlowQueriesSummed;
use Domain\Core\Agents\Jobs\SendSlowQuerySummary;
use Domain\Core\Agents\Listeners\NoticeSlowQuery;
use Domain\Core\Agents\Tests\Support\WorksOnJournal;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendSlowQuerySummary::class)]
final class SendSlowQuerySummaryTest extends EngineTestCase
{
    use WorksOnJournal;

    public function test_developers_hear_one_summary_of_the_previous_hour_without_the_query_text(): void
    {
        $this->travelTo(now()->startOfHour());

        $worker = $this->workerTalkingWith($this->actor());

        $this->letWorkOnJournal($worker);

        $listener = $this->app->make(NoticeSlowQuery::class);

        $listener->handle(new SlowQueryFound('first', 'select * from tasks', 300, 'unknown'));
        $listener->handle(new SlowQueryFound('second', 'select * from actors', 350, 'unknown'));

        $this->recordEvents();

        $this->app->call([new SendSlowQuerySummary(), 'handle']);

        $this->assertNotRaised(SlowQueriesSummed::class);

        $this->travel(1)->hours();

        $this->app->call([new SendSlowQuerySummary(), 'handle']);
        $this->app->call([new SendSlowQuerySummary(), 'handle']);

        $this->assertRaisedTimes(SlowQueriesSummed::class, 1);

        $this->assertRaised(
            SlowQueriesSummed::class,
            static fn (SlowQueriesSummed $summed): bool => $summed->actorIds === [$worker->actorId()]
                && $summed->count === 2,
        );
    }

    public function test_a_slow_query_summary_does_not_start_an_agent_on_another_project(): void
    {
        $this->travelTo(now()->startOfHour());
        $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($this->newActor());

        $listener = $this->app->make(NoticeSlowQuery::class);

        $listener->handle(new SlowQueryFound('first', 'select * from tasks', 300, 'unknown'));

        $this->recordEvents();

        $this->travel(1)->hours();

        $this->app->call([new SendSlowQuerySummary(), 'handle']);

        $this->assertNotRaised(SlowQueriesSummed::class);
    }
}
