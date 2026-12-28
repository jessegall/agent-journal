<?php

declare(strict_types=1);

namespace Tests\Engine\Queue;

use App\Engine\Bus\CommandBus;
use App\Engine\Queue\UniqueJobDispatcher;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\UniqueJobSkipped;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Engine\Queue\Fixtures\CollectionCount;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UniqueJobDispatcher::class)]
final class UniqueJobDispatcherTest extends EngineTestCase
{
    public function test_the_journal_sends_its_jobs_through_it(): void
    {
        $this->assertInstanceOf(UniqueJobDispatcher::class, $this->app->make(Dispatcher::class));
        $this->assertInstanceOf(UniqueJobDispatcher::class, $this->app->make(QueueingDispatcher::class));
    }

    public function test_a_unique_job_is_queued_once_while_the_first_waits(): void
    {
        Queue::fake();

        $this->send('novels');
        $this->send('novels');
        $this->send('poems');

        $this->assertSame(['novels', 'poems'], $this->queuedCollections());
    }

    public function test_a_unique_job_the_command_bus_sends_is_queued_once(): void
    {
        Queue::fake();

        $bus = $this->app->make(CommandBus::class);
        $bus->sendLeft(new CollectionCount('novels'));
        $bus->sendLeft(new CollectionCount('novels'));

        $this->assertSame(['novels'], $this->queuedCollections());
    }

    public function test_the_lock_a_killed_worker_left_ends(): void
    {
        Queue::fake();

        $this->send('novels');

        $this->travel(299)->seconds();
        $this->send('novels');
        $this->assertSame(['novels'], $this->queuedCollections());

        $this->travel(2)->seconds();
        $this->send('novels');
        $this->assertSame(['novels', 'novels'], $this->queuedCollections());
    }

    public function test_the_static_dispatch_queues_a_unique_job_once(): void
    {
        Queue::fake();

        CollectionCount::dispatch('novels');
        CollectionCount::dispatch('novels');
        $this->send('novels');

        $this->assertSame(['novels'], $this->queuedCollections());
    }

    public function test_static_and_direct_dispatch_share_the_same_uniqueness_check(): void
    {
        Queue::fake();
        Event::fake([UniqueJobSkipped::class]);

        $this->send('novels');
        CollectionCount::dispatch('novels');
        $this->send('novels');

        $this->assertSame(['novels'], $this->queuedCollections());
        Event::assertDispatchedTimes(UniqueJobSkipped::class, 2);
    }

    public function test_a_job_that_runs_at_once_is_never_left_out(): void
    {
        $ended = 0;
        Event::listen(JobProcessed::class, static function () use (&$ended): void {
            $ended++;
        });

        Queue::fake();
        $this->send('novels');
        Queue::swap(Queue::getFacadeRoot()->queue);

        $this->send('novels');
        $this->send('novels');

        $this->assertSame(2, $ended);
    }

    public function test_a_job_the_queue_did_not_take_leaves_no_lock(): void
    {
        Queue::fake();
        Queue::beforePushing(static fn () => throw new RuntimeException('The queue is away.'));

        $this->assertThrows(fn () => $this->send('novels'), RuntimeException::class);

        Queue::fake();
        $this->send('novels');

        $this->assertSame(['novels'], $this->queuedCollections());
    }

    /**
     * Sends the job through the injected dispatcher, as the listeners and jobs do.
     */
    private function send(string $collection): void
    {
        $this->app->make(Dispatcher::class)->dispatch(new CollectionCount($collection));
    }

    /**
     * @return list<string>
     */
    private function queuedCollections(): array
    {
        return Queue::pushed(CollectionCount::class)->map(static fn (CollectionCount $job): string => $job->collection)->values()->all();
    }
}
