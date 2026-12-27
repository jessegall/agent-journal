<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\RecordProgramProbe\RecordProgramProbeCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Tests\Support\ToolkitAttemptTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(RecordProgramProbeCommand::class)]
final class RecordProgramProbeTest extends ToolkitAttemptTestCase
{
    public function test_the_first_check_moves_the_build_to_checking(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));

        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Checking));
    }

    public function test_a_check_from_an_older_attempt_or_a_strange_worker_changes_nothing(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->finish($this->build, 1, 'secret-1');
        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-2');

        $version = $this->build->refresh()->version;

        $this->recordEvents();

        foreach ([[1, 'secret-1'], [2, 'not-the-secret']] as [$number, $secret]) {
            $this->probe($this->build, $number, $secret, 'rg', ProbeStatus::Passed);
        }

        $build = $this->build->refresh();

        $this->assertSame($version, $build->version);
        $this->assertTrue($build->status->is(BuildStatus::Building));
        $this->assertSame(2, $build->active_attempt->get());
    }

    public function test_a_check_after_the_time_of_the_worker_ran_out_changes_nothing(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->travel(31)->minutes();
        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
    }
}
