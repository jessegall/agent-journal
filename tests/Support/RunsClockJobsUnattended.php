<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\Contracts\Journal;
use Illuminate\Foundation\Application;

/**
 * Runs each job of the clock a test runs through the container while nobody acts, as the clock does.
 */
trait RunsClockJobsUnattended
{
    /**
     * Binds the handle() of every job of the clock, so a test can't run one as the actor it acts as.
     */
    private function runClockJobsUnattended(): void
    {
        $jobs = $this->app->make(Journal::class)->extensions()->withAttribute(RunEvery::class);

        foreach ($jobs->all() as $job) {
            $this->app->bindMethod("{$job->name}@handle", self::handleUnattended(...));
        }
    }

    /**
     * Runs the job's handle() with nobody acting, and gives the actor back after it.
     */
    private static function handleUnattended(object $job, Application $app): mixed
    {
        $handle = $job->handle(...);
        $run = static fn (): mixed => $app->call($handle);

        return $app->make(CurrentActor::class)->withoutActor($run);
    }
}
