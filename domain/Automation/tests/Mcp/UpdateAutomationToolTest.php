<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\UpdateAutomationTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateAutomationTool::class)]
final class UpdateAutomationToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_an_agent_changes_the_definition_in_its_chat(): void
    {
        [$agent] = $this->workingPlace();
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
}
