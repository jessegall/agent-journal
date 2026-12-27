<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Mcp\Tools\UpdateAutomationTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateAutomationTool::class)]
final class UpdateAutomationToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_an_agent_changes_the_definition_in_its_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(UpdateAutomationTool::class, [
                ...self::definition(),
                'automation' => $automation->id,
                'version' => $automation->version,
                'title' => 'Morning check',
                'limit' => 'daily',
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('automations', [
            'id' => $automation->id,
            'title' => 'Morning check',
            'limit' => 'daily',
        ]);
    }

    public function test_a_change_in_another_chat_asks_the_user_also_for_an_automation_that_ran_without(): void
    {
        [$agent, $home] = $this->workingHome();
        $automation = $this->createdBy($agent);

        $this->assertSame(AutomationStatus::On, $automation->status);

        $user = $this->actor();

        $this->workInRun($agent, $this->chatOf($user, $agent));

        $this->asActor($agent, static function () use ($automation, $home): void {
            JournalServer::tool(UpdateAutomationTool::class, [
                ...self::definition(),
                'automation' => $automation->id,
                'chat' => $home,
                'version' => $automation->version,
                'title' => 'Morning check',
            ])->assertHasNoErrors();
        });

        $this->assertSame(AutomationStatus::NeedsYou, $automation->refresh()->status);
    }
}
