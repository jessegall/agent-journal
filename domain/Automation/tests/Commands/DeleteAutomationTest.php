<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\PicksOccurrences;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteAutomationCommand::class)]
final class DeleteAutomationTest extends EngineTestCase
{
    use MakesAutomations;
    use PicksOccurrences;

    public function test_the_automation_goes_with_its_runs(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        $this->admit($automation->id, self::occurrenceOf($automation));
        $this->assertDatabaseCount('automation_runs', 1);

        $this->recordEvents();
        $this->dispatch(new DeleteAutomationCommand($automation->id));

        $this->assertDatabaseCount('automations', 0);
        $this->assertDatabaseCount('automation_runs', 0);

        $this->assertRaised(
            AutomationDeleted::class,
            static fn (AutomationDeleted $event): bool => $event->place === $automation->place,
        );
    }
}
