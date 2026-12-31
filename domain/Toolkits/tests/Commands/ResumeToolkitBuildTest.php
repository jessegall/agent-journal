<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\ResumeToolkitBuild\ResumeToolkitBuildCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeToolkitBuildCommand::class)]
final class ResumeToolkitBuildTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsToolkitImages;
    use WorksToolkitAttempts;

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

    public function test_a_build_left_halfway_is_interrupted_and_queued_once_more_with_its_probes_kept(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);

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

    public function test_an_image_whose_build_was_cut_off_twice_says_why_it_failed(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);

        $this->leaveHalfway('secret-1');
        $this->assertTrue($this->storedImage($image)->status->is(ImageStatus::Building));

        $this->leaveHalfway('secret-2');

        $stored = $this->storedImage($image);

        $this->assertTrue($stored->status->is(ImageStatus::Failed));
        $this->assertSame(__('toolkits.build.cut_off'), $stored->failedBuild()->get()->problemText());
    }

    public function test_what_the_lost_worker_still_reports_changes_nothing(): void
    {
        $this->leaveHalfway('secret-1');
        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);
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
