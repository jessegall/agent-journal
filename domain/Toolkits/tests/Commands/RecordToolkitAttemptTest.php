<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Commands\RecordToolkitAttempt\RecordToolkitAttemptCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;

#[CommandTest(RecordToolkitAttemptCommand::class)]
final class RecordToolkitAttemptTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use WorksToolkitAttempts;

    private ToolkitBuild $build;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogCommand());

        $profile = $this->profile();

        $this->observeTarget('claude');

        $this->saveKits($profile, 0, ['search@1']);

        $this->build = $this->buildsOf($profile)->sole();
    }

    public function test_a_build_where_fd_failed_and_rg_passed_ends_partial_with_only_rg_offered(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->check($this->build, 1, 'secret-1', 'rg', 'passed');
        $this->check($this->build, 1, 'secret-1', 'fd', 'failed');

        $this->finish($this->build, 1, 'secret-1');

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Partial));
        $this->assertSame(1, $build->published_attempt->get());
        $this->assertSame(['rg'], $build->publishedTools());
        $this->assertTrue($build->firstAttemptsNumbered(1)->get()->proof_digest->isDefined());
    }

    public function test_every_check_passing_makes_the_build_ready_and_the_first_check_moves_it_to_checking(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));

        $this->check($this->build, 1, 'secret-1', 'rg', 'passed');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Checking));

        $this->check($this->build, 1, 'secret-1', 'fd', 'passed');
        $this->finish($this->build, 1, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Ready));
        $this->assertSame(['fd', 'rg'], $this->build->publishedTools());
    }

    public function test_missing_evidence_interrupts_and_a_failed_install_or_essential_check_fails(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->finish($this->build, 1, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Interrupted));

        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-2');
        $this->check($this->build, 2, 'secret-2', 'rg', 'passed');
        $this->finish($this->build, 2, 'secret-2', installFailed: true);

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Failed));

        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-3');
        $this->check($this->build, 3, 'secret-3', 'driver', 'failed', essential: true);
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

        $this->check($this->build, 1, 'secret-1', 'rg', 'passed');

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
        $this->check($this->build, 1, 'secret-1', 'rg', 'passed');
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
