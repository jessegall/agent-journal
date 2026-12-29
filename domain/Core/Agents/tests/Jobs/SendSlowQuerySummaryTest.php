<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\SendSlowQuerySummary;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Listeners\NoticeSlowQuery;
use Domain\Core\Agents\Tests\Support\WorksOnJournal;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendSlowQuerySummary::class)]
final class SendSlowQuerySummaryTest extends EngineTestCase
{
    use WorksOnJournal;

    public function test_developers_hear_one_summary_of_the_previous_hour_without_the_query_text(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->travelTo(now()->startOfHour());
        $worker = $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($worker);
        $listener = $this->app->make(NoticeSlowQuery::class);
        $listener->handle(new SlowQueryFound('first', 'select * from tasks', 300, 'unknown'));
        $listener->handle(new SlowQueryFound('second', 'select * from actors', 350, 'unknown'));

        $this->recordEvents();
        $this->app->call([new SendSlowQuerySummary(), 'handle']);

        $this->assertNotRaised(AgentNoticeHeld::class);

        $this->travel(1)->hours();
        $this->app->call([new SendSlowQuerySummary(), 'handle']);
        $this->app->call([new SendSlowQuerySummary(), 'handle']);

        $this->assertRaisedTimes(AgentNoticeHeld::class, 1);
        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $held): bool => $held->actorId === $worker->actorId()
                && str_contains($held->text, '2 new slow queries')
                && str_contains($held->text, 'system_log_index')
                && ! str_contains($held->text, 'select'),
        );
    }

    public function test_a_slow_query_summary_does_not_start_an_agent_on_another_project(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->travelTo(now()->startOfHour());
        $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($this->newActor());
        $listener = $this->app->make(NoticeSlowQuery::class);
        $listener->handle(new SlowQueryFound('first', 'select * from tasks', 300, 'unknown'));

        $this->recordEvents();
        $this->travel(1)->hours();
        $this->app->call([new SendSlowQuerySummary(), 'handle']);

        $this->assertNotRaised(AgentNoticeHeld::class);
    }
}
