<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Support\Facades\Queue;

#[CommandTest(ResumeToolkitBuildCommand::class)]
final class ResumeToolkitBuildTest extends EngineTestCase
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

    public function test_a_build_left_halfway_is_interrupted_and_queued_once_more_with_its_probes_kept(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->probe($this->build, 1, 'secret-1', 'rg', 'passed');

        $this->travel(32)->minutes();
        $this->dispatch(new ResumeToolkitBuildCommand($this->build->id));

        $build = $this->build->refresh();
        $attempt = $build->firstAttemptsNumbered(1)->get();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertTrue($attempt->status->is(BuildStatus::Interrupted));
        $this->assertTrue($attempt->ended_at->isDefined());
        $this->assertCount(1, $build->getProbesOfAttempt(1));

        Queue::assertPushed(
            RunToolkitBuild::class,
            static fn (RunToolkitBuild $job): bool => $job->version === $build->version,
        );
    }

    public function test_a_build_left_halfway_twice_waits_for_a_retry(): void
    {
        $this->leaveHalfway('secret-1');
        $this->leaveHalfway('secret-2');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Interrupted));

        $this->retryBuild($this->build);
        $this->leaveHalfway('secret-3');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Queued));
    }

    public function test_what_the_lost_worker_still_reports_changes_nothing(): void
    {
        $this->leaveHalfway('secret-1');
        $this->probe($this->build, 1, 'secret-1', 'rg', 'passed');
        $this->finish($this->build, 1, 'secret-1');

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertCount(0, $build->getProbesOfAttempt(1));
    }

    public function test_a_build_whose_worker_still_has_time_is_left_alone(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->dispatch(new ResumeToolkitBuildCommand($this->build->id));

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
    }

    /**
     * Claims the build with the secret, and resumes it after its worker's time is up.
     */
    private function leaveHalfway(string $secret): void
    {
        $this->claim($this->build, $secret);
        $this->travel(32)->minutes();
        $this->dispatch(new ResumeToolkitBuildCommand($this->build->id));
    }
}
