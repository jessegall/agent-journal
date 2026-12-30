<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ClockJobCalls;

use Illuminate\Contracts\Container\Container;

final class RunsJobs
{
    public function __construct(private readonly Container $app) {}

    public function run(): void
    {
        $job = new Sweeper();
        $this->app->call([$job, 'handle']);
        $this->app->call([new Sweeper(), 'handle']);
        $this->app->call([$this->app->make(Sweeper::class), 'handle']);
        $this->app->call([new Sweeper(), 'handle']);
        new Mailer()->handle();
        $this->app->call([new Sweeper(), 'handle']);
    }

    public function another(): void
    {
        $job = new Mailer();
        $job->handle();
        $job = new Sweeper();
        $this->app->call([$job, 'handle']);
        $other = function (): void {
            $job = new Mailer();
            $job->handle();
        };
        if (random_int(0, 1)) {
            $job = new Mailer();
        }
        $job->handle();
    }
}
