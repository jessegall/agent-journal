<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Queue\QueueReleases;
use App\Engine\Queue\ReleaseQueue;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Queue\Jobs\RedisJob;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseQueue::class)]
final class ReleaseQueueTest extends EngineTestCase
{
    private string $line;

    private string $earlier;

    private string $later;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->line = 'release-test-'.Str::lower((string) Str::ulid());
        $this->earlier = 'earlier-'.Str::random(8);
        $this->later = 'later-'.Str::random(8);
    }

    public function test_a_worker_of_an_earlier_release_leaves_a_job_of_a_later_one_to_that_release(): void
    {
        $earlier = $this->queueOf(new Some($this->earlier));
        $later = $this->queueOf(new Some($this->later));

        // Each release is noted when it first takes a job.
        $this->assertNull($earlier->pop());

        $this->travel(1)->seconds();

        $later->pushRaw($this->payloadOf($this->later));

        $this->assertNull($earlier->pop());

        $this->travel(2)->seconds();

        $job = $later->pop();

        $this->assertInstanceOf(RedisJob::class, $job);
        $this->assertSame(1, $job->attempts());

        $job->delete();
    }

    public function test_a_worker_runs_the_jobs_of_its_own_release_of_earlier_ones_and_of_none(): void
    {
        $this->queueOf(new Some($this->earlier))->pop();

        $this->travel(1)->seconds();

        $later = $this->queueOf(new Some($this->later));

        foreach ([$this->later, $this->earlier, null] as $release) {
            $later->pushRaw($this->payloadOf($release));

            $job = $later->pop();

            $this->assertNotNull($job);

            $job->delete();
        }
    }

    public function test_a_job_nothing_took_for_a_long_while_runs_on_whatever_takes_it(): void
    {
        $earlier = $this->queueOf(new Some($this->earlier));
        $earlier->pop();
        $earlier->pushRaw($this->payloadOf($this->later));

        $this->travel(11)->minutes();

        $job = $earlier->pop();

        $this->assertNotNull($job);

        $job->delete();
    }

    public function test_a_program_that_knows_no_release_runs_every_job(): void
    {
        $queue = $this->queueOf(new None());

        $queue->pushRaw($this->payloadOf($this->later));

        $job = $queue->pop();

        $this->assertNotNull($job);

        $job->delete();
    }

    /**
     * The queue as a program of the release sees it.
     *
     * @param  Option<string>  $release
     * @return ReleaseQueue
     */
    private function queueOf(Option $release): ReleaseQueue
    {
        $queue = new ReleaseQueue(
            $this->app->make(Factory::class),
            ['queue' => $this->line, 'connection' => 'default'],
            new QueueReleases($release),
        );

        $queue->setContainer($this->app);
        $queue->setConnectionName('redis');

        return $queue;
    }

    /**
     * A queued job as the release wrote it now.
     */
    private function payloadOf(string|null $release): string
    {
        return (string) json_encode([
            'job' => 'job',
            'data' => [],
            'attempts' => 0,
            'createdAt' => now()->getTimestamp(),
            ...($release === null ? [] : ['release' => $release]),
        ]);
    }
}
