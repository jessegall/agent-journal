<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationSwitched;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Tests\Support\ClosedDesks;
use Domain\Automation\Tests\Support\DeskAccess;
use Domain\Automation\Tests\Support\MakesAutomations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SwitchAutomationCommand::class)]
final class SwitchAutomationTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_an_automation_goes_off_and_on_again(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->recordEvents();

        $off = $this->switchTo(false, $automation->id, 1);

        $this->assertSame(AutomationStatus::Off, $off->status);
        $this->assertTrue($off->nextAt->isEmpty());

        $on = $this->switchTo(true, $automation->id, 2);

        $this->assertSame(AutomationStatus::On, $on->status);
        $this->assertSame(3, $on->version);
        $this->assertTrue(self::moment($on->nextAt->get())->equalTo('2027-02-01T09:30:00Z'));
        $this->assertRaisedTimes(AutomationSwitched::class, 2);
    }

    public function test_it_does_not_go_on_for_a_time_that_is_over(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->switchTo(false, $automation->id, 1);

        $this->travel(2)->hours();

        try {
            $this->switchTo(true, $automation->id, 2);

            $this->fail('It went on.');
        } catch (AutomationRefused $refused) {
            $this->assertSame('automation.time_passed', $refused->refusal);
        }

        $this->assertSame(AutomationStatus::Off, $this->stored($automation->id)->status);
    }

    public function test_a_switch_shown_for_an_older_version_changes_nothing(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->switchTo(false, $automation->id, 1);

        $this->assertThrows(fn () => $this->switchTo(true, $automation->id, 1), AutomationRefused::class);
        $this->assertSame(AutomationStatus::Off, $this->stored($automation->id)->status);
    }

    public function test_times_during_a_pause_are_not_missed_times(): void
    {
        $this->actor();

        $repeat = RepeatData::from([
            'type' => RepeatType::Hours,
            'hours' => 2,
            'missedTimes' => CatchUp::EveryOne,
        ]);

        $automation = $this->automationAt('2027-02-01T10:00', repeat: $repeat);

        $this->switchTo(false, $automation->id, 1);

        $this->travelTo('2027-02-01T17:00:00+01:00');

        $on = $this->switchTo(true, $automation->id, 2);

        $this->assertTrue(self::moment($on->nextAt->get())->equalTo('2027-02-01T18:00:00+01:00'));
        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_times_that_were_missed_before_a_pause_are_shown_as_skipped(): void
    {
        $this->actor();

        $repeat = RepeatData::from([
            'type' => RepeatType::Hours,
            'hours' => 2,
            'missedTimes' => CatchUp::EveryOne,
        ]);

        $automation = $this->automationAt('2027-02-01T10:00', repeat: $repeat);

        $this->travelTo('2027-02-01T17:00:00+01:00');

        $this->switchTo(false, $automation->id, 1);

        $skipped = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Skipped, $skipped->status);
        $this->assertSame(4, $skipped->times);
        $this->assertTrue($skipped->scheduled_at->equalTo('2027-02-01T10:00:00+01:00'));

        $last = self::moment($skipped->scheduled_until->get());

        $this->assertTrue($last->equalTo('2027-02-01T16:00:00+01:00'));
    }

    public function test_an_automation_with_a_check_goes_on_only_while_its_maker_has_access(): void
    {
        $trigger = new CheckTriggerData($this->deskOf($this->actor()), 'npm test', 5);
        $check = $this->automationOn($trigger);

        $this->switchTo(false, $check->id, 1);

        $this->app->instance(DeskAccess::class, new ClosedDesks());

        $this->assertThrows(fn () => $this->switchTo(true, $check->id, 2), AutomationRefused::class);
        $this->assertSame(AutomationStatus::Off, $this->stored($check->id)->status);

        $this->app->instance(DeskAccess::class, new DeskAccess());

        $this->assertSame(AutomationStatus::On, $this->switchTo(true, $check->id, 2)->status);
    }

    private function switchTo(bool $isOn, string $id, int $version): AutomationResource
    {
        return $this->dispatch(new SwitchAutomationCommand($id, SwitchAutomationData::new($isOn, $version)));
    }
}
