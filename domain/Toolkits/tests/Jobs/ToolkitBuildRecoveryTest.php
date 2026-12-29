<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\OpenConnections;
use App\Engine\Domains\RunningWorkReader;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Jobs\ToolkitBuildRecovery;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitBuildRecovery::class)]
final class ToolkitBuildRecoveryTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    /**
     * The name of a connection the database never has.
     */
    private const string CLOSED_CONNECTION = '1@0';

    private ToolkitBuild $build;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $this->observeTarget('claude');

        $this->requestBuild(['search@1']);

        $this->build = $this->buildsOf(['search@1'])->sole();
    }

    public function test_a_build_whose_job_got_lost_gets_a_new_one_and_a_fresh_one_does_not(): void
    {
        $this->resumeBuilds();

        Queue::assertPushedTimes(RunToolkitBuild::class, 1);

        $this->travel(36)->minutes();

        $this->resumeBuilds();

        Queue::assertPushedTimes(RunToolkitBuild::class, 2);
    }

    public function test_a_build_whose_worker_is_gone_is_queued_again(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));

        $this->travel(32)->minutes();
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Queued));
    }

    public function test_a_build_of_a_worker_that_died_is_queued_again_at_the_next_round(): void
    {
        $this->claimOver(self::CLOSED_CONNECTION);
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Queued));
    }

    public function test_a_build_of_a_worker_that_lives_is_left_alone(): void
    {
        $this->claimOver($this->app->make(OpenConnections::class)->currentName());
        $this->travel(20)->minutes();
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
        $this->assertSame(1, $this->build->active_attempt->get());
    }

    public function test_an_update_waits_for_a_build_in_work_and_not_for_a_queued_one(): void
    {
        $reader = $this->app->make(RunningWorkReader::class);

        $this->assertSame([], $reader->lines());

        $this->claim($this->build, 'secret-1');

        $this->assertSame(
            [__('toolkits.running_work', ['toolkits' => $this->build->manifest->chosenLine()])],
            $reader->lines(),
        );
    }

    /**
     * Claims the build as a worker with the connection to the database.
     */
    private function claimOver(string $connection): void
    {
        $release = $this->app->make(InstalledCatalogueReader::class)->digest();
        $worker = new BuildWorker('secret-1', $release, new Some($connection));

        $this->dispatch(new ClaimToolkitBuildCommand($this->build->id, $this->build->version, $worker));
    }

    /**
     * Runs the job as the schedule does once a minute.
     */
    private function resumeBuilds(): void
    {
        new ToolkitBuildRecovery()->handle($this->app->make(CommandBus::class));
    }
}
