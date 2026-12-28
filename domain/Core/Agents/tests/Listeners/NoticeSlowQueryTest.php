<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Listeners\NoticeSlowQuery;
use Domain\Core\Agents\Tests\Support\WorksOnJournal;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoticeSlowQuery::class)]
final class NoticeSlowQueryTest extends EngineTestCase
{
    use WorksOnJournal;

    public function test_an_agent_at_work_on_the_journal_hears_which_query_was_slow_and_where_it_was_asked(): void
    {
        Queue::fake([StartWithNotice::class]);

        $worker = $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($worker);

        $this->noticeSlowQuery();

        $this->assertRaisedTimes(AgentNoticeHeld::class, 1);

        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $held): bool => $held->actorId === $worker->actorId()
                && str_contains($held->text, 'select * from "tasks" where "id" = ?')
                && str_contains($held->text, '340 ms')
                && str_contains($held->text, 'domain/Tasks/src/Models/Task.php:12'),
        );
    }

    public function test_an_agent_on_another_project_gets_nothing(): void
    {
        $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($this->newActor());

        $this->noticeSlowQuery();

        $this->assertNotRaised(AgentNoticeHeld::class);
    }

    public function test_the_notice_follows_the_event_by_itself(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->letWorkOnJournal($this->workerTalkingWith($this->actor()));

        $this->app->make(Dispatcher::class)->dispatch($this->slowQuery());

        Queue::assertPushed(StartWithNotice::class, 1);
    }

    /**
     * Hands a slow query to the listener, and records what it raises for it.
     */
    private function noticeSlowQuery(): void
    {
        $this->recordEvents();

        $this->app->make(NoticeSlowQuery::class)->handle($this->slowQuery());
    }

    /**
     * A query that took 340 milliseconds.
     */
    private function slowQuery(): SlowQueryFound
    {
        $sql = 'select * from "tasks" where "id" = ?';

        return new SlowQueryFound('tasks-by-id', $sql, 340, 'domain/Tasks/src/Models/Task.php:12');
    }
}
