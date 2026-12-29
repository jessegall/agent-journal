<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Mcp\Tools\SwitchAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SwitchAutomationTool::class)]
final class SwitchAutomationToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_an_agent_switches_off_an_automation_in_its_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(SwitchAutomationTool::class, [
                'automation' => $automation->id,
                'version' => $automation->version,
                'isOn' => false,
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('automations', [
            'id' => $automation->id,
            'status' => 'off',
        ]);
    }

    public function test_an_automation_the_user_declined_or_never_approved_stays_off_from_another_chat_too(): void
    {
        [$agent, $home, $user] = $this->workingHome();
        $chat = $this->chatOf($user, $agent);
        $declined = $this->decided($this->createdIn($chat, $agent), $user, false);

        $this->switchOn($declined, $agent, $chat)
            ->assertHasErrors([__('automation.refused.decision_required')]);

        $this->asActor($user, fn () => $this->dispatch(new DeleteAutomationCommand($declined->id)));

        $own = $this->createdBy($agent);

        $this->workInRun($agent, $chat);

        $this->switchOn($own, $agent, $home)->assertHasErrors([__('automation.refused.outside_home')]);
    }

    public function test_an_approved_automation_in_another_chat_is_switched_off_and_on_again(): void
    {
        [$agent, , $user] = $this->workingHome();
        $chat = $this->chatOf($user);
        $automation = $this->decided($this->createdIn($chat, $agent), $user, true);

        $this->asActor($agent, static function () use ($automation, $chat): void {
            JournalServer::tool(SwitchAutomationTool::class, [
                'automation' => $automation->id,
                'chat' => $chat,
                'version' => $automation->version,
                'isOn' => false,
            ])->assertHasNoErrors();
        });

        $this->assertSame(AutomationStatus::Off, $automation->refresh()->status);

        $this->switchOn($automation, $agent, $chat)->assertHasNoErrors();

        $this->assertSame(AutomationStatus::On, $automation->refresh()->status);
    }

    public function test_an_agent_does_not_switch_on_what_its_user_switched_off(): void
    {
        [$agent, $home, $user] = $this->workingHome();
        $automation = $this->createdBy($agent);
        $off = new SwitchAutomationData(false, $automation->version);

        $this->asActor($user, fn () => $this->dispatch(new SwitchAutomationCommand($automation->id, $off)));
        $automation->refresh();

        $this->switchOn($automation, $agent, $home)
            ->assertHasErrors([__('automation.refused.turned_off_by_user')]);

        $this->assertSame(AutomationStatus::Off, $automation->refresh()->status);
    }

    /**
     * The answer to the agent that switches the automation on in the chat.
     */
    private function switchOn(Automation $automation, Actor $agent, string $chat): TestResponse
    {
        return $this->asActor($agent, static fn (): TestResponse => JournalServer::tool(SwitchAutomationTool::class, [
            'automation' => $automation->id,
            'chat' => $chat,
            'version' => $automation->version,
            'isOn' => true,
        ]));
    }
}
