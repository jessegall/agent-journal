<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Events\AutomationSwitched;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Tests\Support\MakesAutomations;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(SwitchAutomationCommand::class)]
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

    private function switchTo(bool $isOn, string $id, int $version): AutomationResource
    {
        return $this->dispatch(new SwitchAutomationCommand($id, SwitchAutomationData::new($isOn, $version)));
    }
}
