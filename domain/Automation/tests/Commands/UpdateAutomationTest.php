<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Events\AutomationUpdated;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Tests\Support\MakesAutomations;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateAutomationCommand::class)]
final class UpdateAutomationTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_the_automation_takes_what_the_form_sent_and_runs_at_its_new_time(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->recordEvents();

        $changed = $this->change($automation->id, 'Weekly check', '2027-02-02T08:00', 1);

        $this->assertSame('Weekly check', $changed->title);
        $this->assertSame(2, $changed->version);
        $this->assertSame('2027-02-02T08:00', $changed->trigger->localTime);
        $this->assertTrue(self::moment($changed->nextAt->get())->equalTo('2027-02-02T07:00:00Z'));
        $this->assertRaised(AutomationUpdated::class);
    }

    public function test_the_second_of_two_who_change_the_same_automation_is_told_and_overwrites_nothing(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->change($automation->id, 'The first', '2027-02-02T08:00', 1);

        try {
            $this->change($automation->id, 'The second', '2027-02-03T08:00', 1);

            $this->fail('The second change was taken.');
        } catch (AutomationRefused $refused) {
            $this->assertSame('automation.changed_meanwhile', $refused->refusal);
        }

        $kept = $this->stored($automation->id);

        $this->assertSame('The first', $kept->title);
        $this->assertSame(2, $kept->version);
    }

    public function test_an_automation_that_is_off_stays_off(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, 1)));

        $changed = $this->change($automation->id, 'Later', '2027-02-02T08:00', 2);

        $this->assertSame(AutomationStatus::Off, $changed->status);
        $this->assertTrue($changed->nextAt->isEmpty());
    }

    public function test_the_action_stays_for_who_chose_it_whoever_changes_the_automation(): void
    {
        $maker = $this->actor();
        $automation = $this->automationAt('2027-02-01T10:30');

        $this->actor();

        $changed = $this->change($automation->id, 'Weekly check', '2027-02-02T08:00', 1);

        $this->assertSame($maker->actorId(), $changed->action->recipientId);
        $this->assertSame($maker->actorId(), $changed->actorId);
    }

    private function change(string $id, string $title, string $localTime, int $version): AutomationResource
    {
        $data = UpdateAutomationData::new($title, self::timeIn($localTime), self::action(), $version);

        return $this->dispatch(new UpdateAutomationCommand($id, $data));
    }
}
