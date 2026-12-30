<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Listeners\NoticeSlowQuery;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoticeSlowQuery::class)]
final class NoticeSlowQueryTest extends EngineTestCase
{
    public function test_new_kinds_are_counted_without_starting_agents_for_each_one(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->travelTo(now()->startOfHour());

        $events = $this->app->make(Dispatcher::class);
        $cache = $this->app->make(Repository::class);
        $key = NoticeSlowQuery::keyFor(now());

        $events->dispatch($this->slowQuery('first'));
        $events->dispatch($this->slowQuery('second'));

        $this->assertSame(2, (int) $cache->get($key));
        Queue::assertNotPushed(StartWithNotice::class);
    }

    /**
     * A query that took 340 milliseconds.
     */
    private function slowQuery(string $type): SlowQueryFound
    {
        $sql = 'select * from "tasks" where "id" = ?';

        return new SlowQueryFound($type, $sql, 340, 'domain/Tasks/src/Models/Task.php:12');
    }
}
