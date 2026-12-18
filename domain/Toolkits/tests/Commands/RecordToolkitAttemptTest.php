<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Events\ToolkitBuildStepFinished;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Override;

#[CommandTest(RecordToolkitAttemptCommand::class)]
final class RecordToolkitAttemptTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    private ToolkitBuild $build;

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

    public function test_a_build_where_fd_failed_and_rg_passed_ends_partial_with_only_rg_offered(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);
        $this->probe($this->build, 1, 'secret-1', 'fd', ProbeStatus::Failed);

        $this->finish($this->build, 1, 'secret-1');

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Partial));
        $this->assertSame(1, $build->published_attempt->get());
        $this->assertSame(['rg'], $build->publishedTools());
        $this->assertTrue($build->firstAttemptsNumbered(1)->get()->proof_digest->isDefined());
    }

    public function test_every_probe_passing_makes_the_build_ready_and_the_first_probe_moves_it_to_checking(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));

        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Checking));

        $this->probe($this->build, 1, 'secret-1', 'fd', ProbeStatus::Passed);
        $this->finish($this->build, 1, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Ready));
        $this->assertSame(['fd', 'rg'], $this->build->publishedTools());
    }

    public function test_a_finished_install_step_is_kept_and_told_while_the_build_goes_on(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->recordEvents();

        $this->finishStep($this->build, 1, 'secret-1', 'step-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
        $this->assertRaisedTimes(ToolkitBuildStepFinished::class, 1);
    }

    public function test_missing_evidence_interrupts_and_a_failed_install_or_required_probe_fails(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->finish($this->build, 1, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Interrupted));

        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-2');
        $this->probe($this->build, 2, 'secret-2', 'rg', ProbeStatus::Passed);
        $this->finish($this->build, 2, 'secret-2', hasFailedInstall: true);

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Failed));

        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-3');
        $this->probe($this->build, 3, 'secret-3', 'driver', ProbeStatus::Failed, isEssential: true);
        $this->finish($this->build, 3, 'secret-3');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Failed));
        $this->assertTrue($this->build->published_attempt->isEmpty());
    }

    public function test_a_report_from_an_older_attempt_or_another_secret_changes_nothing(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->finish($this->build, 1, 'secret-1');
        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-2');

        $version = $this->build->refresh()->version;

        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);

        $this->finish($this->build, 1, 'secret-1');
        $this->finish($this->build, 2, 'not-the-secret');

        $build = $this->build->refresh();

        $this->assertSame($version, $build->version);
        $this->assertTrue($build->status->is(BuildStatus::Building));
        $this->assertSame(2, $build->active_attempt->get());
    }

    public function test_a_report_after_the_lease_ran_out_changes_nothing(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->travel(31)->minutes();
        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);
        $this->finish($this->build, 1, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
    }

    public function test_a_second_claim_of_the_same_queued_version_starts_no_second_attempt(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->claimAt($this->build, 1, 'secret-2');

        $this->assertSame(1, $this->build->refresh()->countAttempts());
    }
}
