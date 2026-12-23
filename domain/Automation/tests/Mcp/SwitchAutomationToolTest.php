<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\SwitchAutomationTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(SwitchAutomationTool::class)]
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
}
