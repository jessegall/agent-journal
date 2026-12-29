<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * Runs a job from the queue while nothing answers at Docker, and gives what it left in line.
 */
trait RunsWhileDockerIsAway
{
    /**
     * Runs the job as a worker would, and gives the copy of it that waits for Docker.
     *
     * @template TJob of object
     *
     * @param  TJob  $job
     * @return TJob
     */
    private function leftInLineBy(object $job): object
    {
        Queue::fake();
        Http::allowStrayRequests();
        config(['journal.docker.socket' => '/nowhere/docker.sock']);

        $this->app->forgetInstance(DockerService::class);
        $this->app->forgetScopedInstances();
        $this->app->make(Dispatcher::class)->dispatchNow($job);

        $waiting = Queue::pushed($job::class);

        $this->assertCount(1, $waiting);

        $this->app->forgetScopedInstances();

        return $waiting->sole();
    }
}
