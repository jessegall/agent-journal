<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DecideAutomationReachCommand::class)]
final class DecideAutomationReachTest extends EngineTestCase
{
    use MakesAutomations;
    use UsesAutomationTools;

    public function test_only_the_user_of_the_agent_decides_whether_its_automation_reaches_another_chat(): void
    {
        [$agent, , $user] = $this->workingHome();

        $automation = $this->createdIn($this->chatOf($user, $agent), $agent);

        $this->assertSame(AutomationStatus::NeedsYou, $automation->status);

        foreach ([$agent, $this->newActor()] as $other) {
            $this->assertThrows(
                fn () => $this->asActor($other, fn () => $this->dispatch(
                    new DecideAutomationReachCommand($automation->id, $automation->version, true),
                )),
                AuthorizationException::class,
            );
        }

        $approved = $this->decided($automation, $user, true);

        $this->assertSame([ReachDecision::Approved, AutomationStatus::On], [$approved->decision, $approved->status]);
    }

    public function test_a_decision_is_made_once(): void
    {
        [$agent, , $user] = $this->workingHome();

        $automation = $this->createdIn($this->chatOf($user, $agent), $agent);
        $declined = $this->decided($automation, $user, false);

        $this->assertSame([ReachDecision::Declined, AutomationStatus::Off], [$declined->decision, $declined->status]);
        $this->assertThrows(fn () => $this->decided($declined, $user, true), AuthorizationException::class);
    }
}
