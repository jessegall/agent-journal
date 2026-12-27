<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\CheckAutomationReach\CheckAutomationReachCommand;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Tests\Support\ClosedDesks;
use Domain\Automation\Tests\Support\DeskAccess;
use Domain\Automation\Tests\Support\MakesAutomations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckAutomationReachCommand::class)]
final class CheckAutomationReachTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_an_automation_needs_you_once_its_maker_lost_the_place_and_not_before(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:00');
        $command = new CheckAutomationReachCommand($automation->id);

        $this->dispatch($command);
        $this->assertSame(AutomationStatus::On, $this->stored($automation->id)->status);

        $this->app->instance(DeskAccess::class, new ClosedDesks());

        $this->dispatch($command);
        $this->assertSame(AutomationStatus::NeedsYou, $this->stored($automation->id)->status);
    }
}
