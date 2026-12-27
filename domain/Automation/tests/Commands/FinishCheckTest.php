<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\FinishCheck\FinishCheckCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\StartsChecks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishCheckCommand::class)]
final class FinishCheckTest extends EngineTestCase
{
    use MakesAutomations;
    use StartsChecks;

    public function test_a_failed_check_runs_the_automation_and_a_result_of_another_attempt_is_left_alone(): void
    {
        $check = $this->dueCheck();

        Queue::fake([PerformAutomationRun::class]);

        $version = $this->stored($check->id)->edited_version;
        $failed = CheckResultData::exited(1, 'failed');

        $this->dispatch(new FinishCheckCommand($check->id, 'another attempt', $version, $failed));

        Queue::assertNotPushed(PerformAutomationRun::class);
        $this->assertTrue($this->stored($check->id)->check_state->isEmpty());

        $this->dispatch(new FinishCheckCommand($check->id, $this->attemptOf($check), $version, $failed));

        Queue::assertPushed(PerformAutomationRun::class, 1);
        $this->assertSame(CheckStatus::Failing, $this->stored($check->id)->check_state->get()->result->status);
        $this->assertTrue($this->stored($check->id)->check_attempt->isEmpty());
    }

    public function test_a_check_that_passes_runs_nothing(): void
    {
        $check = $this->dueCheck();

        Queue::fake([PerformAutomationRun::class]);

        $version = $this->stored($check->id)->edited_version;
        $passed = CheckResultData::exited(0, 'passed');

        $this->dispatch(new FinishCheckCommand($check->id, $this->attemptOf($check), $version, $passed));

        Queue::assertNotPushed(PerformAutomationRun::class);
        $this->assertSame(CheckStatus::Passing, $this->stored($check->id)->check_state->get()->result->status);
    }
}
