<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Automation\Commands\PerformAutomationRun\PerformAutomationRunCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use RuntimeException;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PerformAutomationRunCommand::class)]
final class PerformAutomationRunTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;

    public function test_the_work_is_done_once_and_leaves_its_receipt(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();
        $perform = new PerformAutomationRunCommand($automation->id, $run->id);

        $this->recordEvents();

        $first = $this->dispatch($perform);
        $again = $this->dispatch($perform);

        $this->assertSame(RunStatus::Succeeded, $first->status);
        $this->assertTrue($first->finishedAt->isDefined());
        $this->assertSame(RecordReference::to(Bookmark::class, $run->id)->toText(), $first->receipt->get());
        $this->assertSame($first->receipt->get(), $again->receipt->get());
        $this->assertDatabaseCount('fixture_bookmarks', 1);
        $this->assertSame(AutomationStatus::Done, $this->stored($automation->id)->status);

        $this->assertRaisedTimes(AutomationRunEnded::class, 1);

        $this->assertRaised(
            AutomationRunEnded::class,
            static fn (AutomationRunEnded $event): bool => $event->runId === $run->id
                && $event->status->is(RunStatus::Succeeded),
        );
    }

    public function test_an_automation_switched_off_after_its_run_started_does_nothing(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, 1)));

        $ended = $this->dispatch(new PerformAutomationRunCommand($automation->id, $run->id));

        $this->assertSame(RunStatus::Cancelled, $ended->status);
        $this->assertTrue($ended->receipt->isEmpty());
        $this->assertDatabaseCount('fixture_bookmarks', 0);
        $this->assertSame(AutomationStatus::Off, $this->stored($automation->id)->status);
    }

    public function test_a_run_that_is_cancelled_leaves_no_more_than_the_runs_that_are_kept(): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(HistoryPruner::KEPT, 1));

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));

        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, 1)));
        $this->dispatch(new PerformAutomationRunCommand($automation->id, $run->id));

        $this->assertSame([$run->id], $this->stored($automation->id)->runs()->pluck('id')->all());
    }

    public function test_work_that_breaks_halfway_leaves_nothing_behind(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30', 'break');
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->assertThrows(
            fn () => $this->dispatch(new PerformAutomationRunCommand($automation->id, $run->id)),
            RuntimeException::class,
        );

        $this->assertDatabaseCount('fixture_bookmarks', 0);
        $this->assertSame(RunStatus::Waiting, AutomationRun::query()->sole()->status);
    }

    public function test_an_action_no_domain_supplies_is_refused(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');
        $run = $this->admit($automation->id, self::occurrenceOf($automation))->get();

        $this->withoutDesks();

        try {
            $this->dispatch(new PerformAutomationRunCommand($automation->id, $run->id));

            $this->fail('The work was done.');
        } catch (AutomationRefused $refused) {
            $this->assertSame('automation.action_unavailable', $refused->refusal);
        }
    }
}
