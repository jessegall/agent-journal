<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Images\ToolkitImageInstaller;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Tests\Support\RefusingFileSource;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[TestSubject(RunToolkitBuild::class)]
final class RunToolkitBuildTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use UsesTestCatalogues;
    use WorksToolkitAttempts;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('first');
        $this->observeTarget('claude');
    }

    public function test_requesting_a_kit_leads_to_a_built_image_without_any_further_step(): void
    {
        $this->requestBuild(['demo-kit@1']);

        $build = $this->buildsOf(['demo-kit@1'])->sole();
        $attempt = $build->firstAttemptsNumbered(1)->get();

        $this->assertTrue($build->status->is(BuildStatus::Ready));
        $this->assertSame(['demo'], $build->publishedTools());
        $this->assertSame(['demo-files'], $attempt->steps);
        $this->assertTrue($attempt->image_digest->isDefined());
        $this->assertTrue($attempt->seal_digest->isDefined());
        $this->assertTrue($attempt->ended_at->isDefined());
    }

    public function test_a_tool_whose_program_does_not_run_is_left_out_and_the_others_are_offered(): void
    {
        $this->importCatalogue('two-steps');

        $this->docker()->containerExitCodes = [0, 0, 127];

        $this->requestBuild(['both-kit@1']);

        $build = $this->buildsOf(['both-kit@1'])->sole();

        $this->assertTrue($build->status->is(BuildStatus::Partial));
        $this->assertSame(['demo'], $build->publishedTools());
    }

    public function test_a_driver_that_does_not_run_fails_the_build(): void
    {
        $this->docker()->exitCode = 1;

        $this->requestBuild(['demo-kit@1']);

        $build = $this->buildsOf(['demo-kit@1'])->sole();

        $this->assertTrue($build->status->is(BuildStatus::Failed));
        $this->assertTrue($build->published_attempt->isEmpty());
    }

    public function test_an_image_that_starts_other_than_the_driver_image_is_not_used(): void
    {
        $this->docker()->changesStart = true;

        $this->assertThrows(fn () => $this->requestBuild(['demo-kit@1']), ImageBuildFailed::class);

        $build = $this->buildsOf(['demo-kit@1'])->sole();

        $this->assertTrue($build->status->is(BuildStatus::Failed));
        $this->assertTrue($build->published_attempt->isEmpty());
    }

    public function test_a_second_request_for_the_same_kit_installs_nothing_again(): void
    {
        $this->requestBuild(['demo-kit@1']);

        $installed = count($this->docker()->builtImages);

        $this->requestBuild(['demo-kit@1']);

        $this->assertCount($installed, $this->docker()->builtImages);
    }

    public function test_a_second_delivery_of_a_claimed_build_runs_nothing(): void
    {
        $this->requestBuild(['demo-kit@1']);

        $build = $this->buildsOf(['demo-kit@1'])->sole();
        $installed = count($this->docker()->builtImages);

        $this->work(new RunToolkitBuild($build->id, 1));

        $this->assertSame(1, $build->countAttempts());
        $this->assertCount($installed, $this->docker()->builtImages);
    }

    public function test_dropping_one_kit_reuses_the_step_that_stays_and_only_assembles_again(): void
    {
        $this->importCatalogue('two-steps');

        $this->requestBuild(['both-kit@1']);

        $installed = count($this->docker()->builtImages);

        $this->requestBuild(['demo-kit@1']);

        $latest = $this->buildsOf(['demo-kit@1'])->sole();

        $this->assertSame(['demo-files'], $latest->firstAttemptsNumbered(1)->get()->steps);
        $this->assertCount($installed + 2, $this->docker()->builtImages);
    }

    public function test_files_unlike_the_reviewed_ones_fail_the_build(): void
    {
        $this->importCatalogue('two-steps');

        $this->requestWhileDownloadsStop(ReleaseFileRefused::digest('extra'));

        $this->assertTrue($this->buildsOf(['both-kit@1'])->sole()->status->is(BuildStatus::Failed));
    }

    public function test_a_lost_connection_interrupts_the_build(): void
    {
        $this->importCatalogue('two-steps');

        $this->requestWhileDownloadsStop(new ConnectionException('Connection reset'));

        $build = $this->buildsOf(['both-kit@1'])->sole();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertSame(1, $build->recoveries);
    }

    public function test_a_job_handed_out_again_after_its_worker_was_killed_does_nothing_and_does_not_fail(): void
    {
        $this->holdBuilds();
        $this->requestBuild(['demo-kit@1']);

        $build = $this->buildsOf(['demo-kit@1'])->sole();
        $job = new RunToolkitBuild($build->id, $build->version);

        $this->claim($build, 'secret-1');
        $this->travel(63)->minutes();

        $this->assertSame([], $this->handledAgain($job));
    }

    /**
     * What a worker reports when it takes the job for the second time.
     *
     * @return list<Throwable>
     */
    private function handledAgain(RunToolkitBuild $job): array
    {
        $payload = json_encode([
            'displayName' => RunToolkitBuild::class,
            'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            'maxTries' => $job->tries,
            'maxExceptions' => $job->maxExceptions,
            'data' => [
                'commandName' => RunToolkitBuild::class,
                'command' => serialize($job),
            ],
        ], JSON_THROW_ON_ERROR);

        $delivered = new class($this->app, $payload, 'images', 'images') extends SyncJob
        {
            #[Override]
            public function attempts(): int
            {
                return 2;
            }
        };

        $failures = [];

        try {
            $this->app->make('queue.worker')->process('images', $delivered, new WorkerOptions());
        } catch (Throwable $failure) {
            $failures[] = $failure;
        }

        return $failures;
    }

    public function test_a_worker_that_is_told_to_stop_halfway_puts_the_build_back_in_the_line_at_once(): void
    {
        $this->holdBuilds();
        $this->requestBuild(['demo-kit@1']);

        $build = $this->buildsOf(['demo-kit@1'])->sole();
        $job = new RunToolkitBuild($build->id, $build->version);
        $before = $this->docker()->builtImages;

        $this->docker()->duringBuild = static fn () => $job->interrupted(SIGTERM);

        $this->work($job);
        $build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertSame(0, $build->recoveries);
        $this->assertTrue($build->firstAttemptsNumbered(1)->get()->status->is(BuildStatus::Interrupted));
        $this->assertSame($before, $this->docker()->builtImages);

        $next = Queue::pushed(
            RunToolkitBuild::class,
            static fn (RunToolkitBuild $queued): bool => $queued->version === $build->version,
        )->sole();

        $this->docker()->duringBuild = null;

        $this->work($next);

        $this->assertTrue($build->refresh()->status->is(BuildStatus::Ready));
    }

    public function test_a_connection_that_breaks_while_the_worker_stops_puts_the_build_back_as_well(): void
    {
        $this->importCatalogue('two-steps');
        $this->holdBuilds();
        $this->requestBuild(['both-kit@1']);

        $build = $this->buildsOf(['both-kit@1'])->sole();
        $job = new RunToolkitBuild($build->id, $build->version);

        $this->docker()->duringBuild = static function () use ($job): void {
            $job->interrupted(SIGTERM);

            throw new ConnectionException('An error was encountered during the progress event');
        };

        $this->work($job);

        $this->assertTrue($build->refresh()->status->is(BuildStatus::Queued));
    }

    /**
     * Runs the job as a worker does.
     */
    private function work(RunToolkitBuild $job): void
    {
        $job->handle($this->app->make(ToolkitImageInstaller::class));
    }

    /**
     * Requests the kit of both steps while every download stops with the fault, which the build's job passes on.
     */
    private function requestWhileDownloadsStop(Throwable $fault): void
    {
        $this->app->instance(LockedFileSource::class, new RefusingFileSource($fault));

        $this->assertThrows(fn () => $this->requestBuild(['both-kit@1']), $fault::class);
    }

    /**
     * The Docker stand-in in place.
     */
    private function docker(): SeenDocker
    {
        return $this->app->make(DockerService::class);
    }
}
