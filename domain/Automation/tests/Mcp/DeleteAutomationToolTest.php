<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\DeleteAutomationTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DeleteAutomationTool::class)]
final class DeleteAutomationToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_an_agent_removes_an_automation_it_can_use_in_its_chat(): void
    {
        [$agent] = $this->workingPlace();
        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(DeleteAutomationTool::class, [
                'automation' => $automation->id,
                'version' => $automation->version,
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseMissing('automations', ['id' => $automation->id]);
    }

    public function test_the_same_agent_cannot_delete_it_from_another_chat(): void
    {
        [$agent] = $this->workingPlace();
        $automation = $this->createdBy($agent);
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$agent]);
        $this->workInRun($agent, $other->id);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(DeleteAutomationTool::class, [
                'automation' => $automation->id,
                'version' => $automation->version,
            ])->assertHasErrors([__('core.policy.unavailable')]);
        });

        $this->assertDatabaseHas('automations', ['id' => $automation->id]);
    }
}
