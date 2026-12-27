<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\RecordBuildStep\RecordBuildStepCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Events\ToolkitBuildStepFinished;
use Domain\Toolkits\Tests\Support\ToolkitAttemptTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(RecordBuildStepCommand::class)]
final class RecordBuildStepTest extends ToolkitAttemptTestCase
{
    public function test_a_finished_install_step_is_kept_and_told_while_the_build_goes_on(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->recordEvents();

        $this->finishStep($this->build, 1, 'secret-1', 'step-1');

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
        $this->assertRaisedTimes(ToolkitBuildStepFinished::class, 1);
    }

    public function test_a_step_from_an_older_attempt_or_a_strange_worker_changes_nothing(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->finish($this->build, 1, 'secret-1');
        $this->retryBuild($this->build);
        $this->claim($this->build, 'secret-2');

        $version = $this->build->refresh()->version;

        $this->recordEvents();

        foreach ([[1, 'secret-1'], [2, 'not-the-secret']] as [$number, $secret]) {
            $this->finishStep($this->build, $number, $secret, 'step-1');
        }

        $build = $this->build->refresh();

        $this->assertSame($version, $build->version);
        $this->assertTrue($build->status->is(BuildStatus::Building));
        $this->assertSame(2, $build->active_attempt->get());
        $this->assertNotRaised(ToolkitBuildStepFinished::class);
    }
}
