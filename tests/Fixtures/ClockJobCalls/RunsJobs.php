<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClockJobCalls;

use Illuminate\Contracts\Container\Container;

final class RunsJobs
{
    public function __construct(private readonly Container $app) {}

    public function run(): void
    {
        $job = new Sweeper();
        $job->handle();
        new Sweeper()->handle();
        $this->app->make(Sweeper::class)->handle();
        $this->app->call([new Sweeper(), 'handle']);
        new Mailer()->handle();
        $this->app->call(new Sweeper()->handle(...));
        $this->app->call([$job, 'handle'], ['job' => $job]);
    }
}
