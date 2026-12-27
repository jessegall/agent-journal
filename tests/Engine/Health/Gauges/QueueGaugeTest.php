<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\QueueGauge;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\Queue;
use Mockery;
use Mockery\MockInterface;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(QueueGauge::class)]
final class QueueGaugeTest extends EngineTestCase
{
    public function test_it_counts_the_jobs_that_wait_and_names_the_longest_line(): void
    {
        config(['queue.connections' => [
            'work' => [
                'driver' => 'redis',
                'queue' => 'default',
            ],
            'search' => [
                'driver' => 'redis',
                'queue' => 'search',
            ],
            'direct' => ['driver' => 'sync'],
        ]]);

        $queues = $this->mock(Factory::class);

        $queues->shouldReceive('connection')->with('work')->andReturn($this->queueOf(5));
        $queues->shouldReceive('connection')->with('search')->andReturn($this->queueOf(120));

        $reading = $this->app->make(QueueGauge::class)->read()->get();

        $this->assertSame(125.0, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame('120', $reading->causes[0]->value);
    }

    /**
     * A queue in which so many jobs wait.
     */
    private function queueOf(int $size): MockInterface
    {
        $queue = Mockery::mock(Queue::class);

        $queue->shouldReceive('pendingSize')->andReturn($size);

        return $queue;
    }
}
