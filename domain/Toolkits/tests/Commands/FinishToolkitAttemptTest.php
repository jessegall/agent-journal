<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\FinishToolkitAttempt\FinishToolkitAttemptCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Tests\Support\ToolkitAttemptTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(FinishToolkitAttemptCommand::class)]
final class FinishToolkitAttemptTest extends ToolkitAttemptTestCase
{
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

    public function test_every_check_passing_makes_the_build_ready(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);
        $this->probe($this->build, 1, 'secret-1', 'fd', ProbeStatus::Passed);
        $this->finish($this->build, 1, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Ready));
        $this->assertSame(['fd', 'rg'], $this->build->publishedTools());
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

    public function test_an_end_from_an_older_attempt_or_a_strange_worker_changes_nothing(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->finish($this->build, 1, 'secret-1');
        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-2');

        $version = $this->build->refresh()->version;

        $this->recordEvents();

        foreach ([[1, 'secret-1'], [2, 'not-the-secret']] as [$number, $secret]) {
            $this->finish($this->build, $number, $secret);
        }

        $build = $this->build->refresh();

        $this->assertSame($version, $build->version);
        $this->assertTrue($build->status->is(BuildStatus::Building));
        $this->assertSame(2, $build->active_attempt->get());
    }

    public function test_an_end_after_the_time_of_the_worker_ran_out_changes_nothing(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->travel(31)->minutes();
        $this->finish($this->build, 1, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
    }
}
