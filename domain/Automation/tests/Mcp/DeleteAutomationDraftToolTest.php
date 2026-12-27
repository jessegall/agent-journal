<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\CreateAutomationDraftTool;
use Domain\Automation\Mcp\Tools\DeleteAutomationDraftTool;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAutomationDraftTool::class)]
final class DeleteAutomationDraftToolTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_an_agent_deletes_its_draft(): void
    {
        [$agent] = $this->workingHome();

        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationDraftTool::class, [
                ...self::completeFields(),
                'requestKey' => 'too much',
            ])->assertHasNoErrors();

            JournalServer::tool(DeleteAutomationDraftTool::class, [
                'draft' => AutomationDraft::query()->sole()->id,
            ])->assertHasNoErrors();
        });

        $this->assertSame(0, AutomationDraft::query()->count());
    }
}
