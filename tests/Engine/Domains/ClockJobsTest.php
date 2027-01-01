<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\Contracts\Journal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

#[WalkerTest]
final class ClockJobsTest extends EngineTestCase
{
    public function test_every_job_of_the_clock_runs_while_nobody_acts(): void
    {
        Http::fake(['docker/*' => Http::response([]), '*' => Http::response()]);
        Process::fake();
        $this->actingOwner();
        $jobs = $this->app->make(Journal::class)->extensions()->withAttribute(RunEvery::class)->all();

        $this->assertNotEmpty($jobs);

        foreach ($jobs as $job) {
            $handle = [$this->app->make($job->name), 'handle'];

            $this->assertTrue($this->app->hasMethodBinding($job->name.'@handle'), $job->name);

            $this->app->call($handle);
        }

        $this->assertTrue($this->current()->acting()->isDefined());
    }
}
