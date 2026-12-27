<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Automation\Commands\FailAutomationRun\FailAutomationRunCommand;
use Domain\Automation\Commands\PerformAutomationRun\PerformAutomationRunCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(FailAutomationRunCommand::class)]
final class FailAutomationRunTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;

    public function test_the_run_says_why_and_its_automation_needs_someone(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->recordEvents();

        $failed = $this->dispatch(new FailAutomationRunCommand($automation->id, $run->id, 'The desk is gone.'));

        $this->assertSame(RunStatus::Failed, $failed->status);
        $this->assertSame('The desk is gone.', $failed->reason->get());
        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($automation->id)->status);
        $this->assertRaised(AutomationRunEnded::class);
    }

    public function test_a_run_whose_work_is_done_does_not_fail_any_more(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->dispatch(new PerformAutomationRunCommand($automation->id, $run->id));

        $kept = $this->dispatch(new FailAutomationRunCommand($automation->id, $run->id, 'Too late.'));

        $this->assertSame(RunStatus::Succeeded, $kept->status);
        $this->assertTrue($kept->reason->isEmpty());
        $this->assertSame(AutomationStatus::Done, $this->stored($automation->id)->status);
    }

    public function test_a_run_that_fails_leaves_no_more_than_the_runs_that_are_kept(): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(HistoryPruner::KEPT, 1));

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));

        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->dispatch(new FailAutomationRunCommand($automation->id, $run->id, 'The desk is gone.'));

        $this->assertSame([$run->id], $this->stored($automation->id)->runs()->pluck('id')->all());
    }
}
