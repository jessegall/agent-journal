<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Trial\SilentQueues;
use Illuminate\Queue\NullQueue;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SilentQueues::class)]
final class SilentQueuesTest extends EngineTestCase
{
    public function test_every_connection_a_job_can_name_drops_its_jobs(): void
    {
        $this->app->make(SilentQueues::class)->silence();

        foreach (array_keys(config('queue.connections')) as $name) {
            $this->assertInstanceOf(NullQueue::class, Queue::connection($name), $name);
        }
    }
}
