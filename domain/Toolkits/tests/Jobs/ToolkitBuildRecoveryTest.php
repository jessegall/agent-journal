<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\RunningWorkReader;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Jobs\ToolkitBuildRecovery;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Support\Facades\Queue;

#[Tests(ToolkitBuildRecovery::class)]
final class ToolkitBuildRecoveryTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use WorksToolkitAttempts;

    private ToolkitBuild $build;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $profile = $this->profile();

        $this->observeTarget('claude');

        $this->saveKits($profile, 0, ['search@1']);

        $this->build = $this->buildsOf($profile)->sole();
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

    public function test_an_update_waits_for_a_build_in_work_and_not_for_a_queued_one(): void
    {
        $reader = $this->app->make(RunningWorkReader::class);

        $this->assertSame([], $reader->lines());

        $this->claim($this->build, 'secret-1');

        $this->assertSame([__('toolkits.running_work', ['toolkits' => $this->build->manifest->chosenLine()])], $reader->lines());
    }

    /**
     * Runs the job as the schedule does once a minute.
     */
    private function resumeBuilds(): void
    {
        new ToolkitBuildRecovery()->handle($this->app->make(CommandBus::class));
    }
}
