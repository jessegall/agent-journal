<?php

declare(strict_types=1);

namespace Tests\Engine\Queue;

use App\Engine\Queue\ReturnWhileDockerIsAway;
use Closure;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Attributes;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReturnWhileDockerIsAway::class)]
final class ReturnWhileDockerIsAwayTest extends EngineTestCase
{
    public function test_a_queued_job_waits_in_line_until_docker_was_away_too_long(): void
    {
        Queue::fake();

        $job = $this->jobThatThrows($this->lost(...));

        foreach (range(1, 6) as $round) {
            $this->app->make(Dispatcher::class)->dispatchNow($job);
            $this->travel(50)->seconds();
        }

        Queue::assertPushed($job::class, 6);

        $this->expectException(ConnectionException::class);

        $this->app->make(Dispatcher::class)->dispatchNow($job);
    }

    public function test_a_job_that_runs_at_once_fails_as_its_caller_waits(): void
    {
        $this->expectException(ConnectionException::class);

        $this->app->make(Dispatcher::class)->dispatchNow($this->jobThatThrows($this->lost(...)));
    }

    public function test_a_docker_that_took_the_request_and_never_answered_is_a_failure(): void
    {
        Queue::fake();

        $job = $this->jobThatThrows(static fn (): ConnectionException => new ConnectionException('Timed out'));

        $this->expectException(ConnectionException::class);

        $this->app->make(Dispatcher::class)->dispatchNow($job);
    }

    public function test_the_job_goes_back_without_the_hold_of_its_worker(): void
    {
        Queue::fake();

        $job = $this->jobThatThrows($this->lost(...));
        $job->setJob(new SyncJob($this->app, '{}', 'sync', 'sync'));

        $this->app->make(Dispatcher::class)->dispatchNow($job);

        $this->assertNull(Queue::pushed($job::class)->sole()->job);
    }

    public function test_a_job_marked_for_the_long_line_goes_back_to_that_line(): void
    {
        $fake = Queue::fake();
        $factory = $this->mock(Factory::class);
        $factory->shouldReceive('connection')->with('long')->once()->andReturn($fake);

        $job = new
        #[Attributes\Queue('long'), Attributes\Connection('long')]
        class($this->lost(...)) implements ShouldQueue
        {
            use InteractsWithQueue;

            public function __construct(private readonly Closure $failure) {}

            public function handle(): void
            {
                throw ($this->failure)();
            }
        };

        $returns = $this->app->make(ReturnWhileDockerIsAway::class);
        $returns->handle($job, static fn (object $job): mixed => $job->handle());

        Queue::assertPushedOn('long', $job::class);
    }

    /**
     * A queued job that fails with what the closure gives.
     *
     * @param  Closure(): ConnectionException  $failure
     * @return ShouldQueue
     */
    private function jobThatThrows(Closure $failure): ShouldQueue
    {
        return new class($failure) implements ShouldQueue
        {
            use InteractsWithQueue;

            public function __construct(private readonly Closure $failure) {}

            public function handle(): void
            {
                throw ($this->failure)();
            }
        };
    }

    /**
     * The failure of a request nothing could connect to Docker for.
     */
    private function lost(): ConnectionException
    {
        $cause = new ConnectException('Failed to connect', new Request('GET', 'http://docker/containers/json'));

        return new ConnectionException($cause->getMessage(), previous: $cause);
    }
}
