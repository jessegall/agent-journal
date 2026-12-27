<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\DeleteAutomationDraftTool;
use Domain\Automation\Mcp\Tools\IndexAutomationDraftsTool;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexAutomationDraftsTool::class)]
final class IndexAutomationDraftsToolTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_an_agent_reaches_no_draft_in_a_chat_it_and_its_user_are_not_in(): void
    {
        [$agent] = $this->workingHome();

        $other = $this->newActor();
        $chat = $this->chatOf($other);
        $draft = $this->asActor($other, fn () => $this->draftIn("inbox:{$chat}", self::completeFields()));

        $this->asActor($agent, static function () use ($draft, $chat): void {
            JournalServer::tool(IndexAutomationDraftsTool::class, ['chat' => $chat])->assertHasErrors();

            JournalServer::tool(DeleteAutomationDraftTool::class, [
                'draft' => $draft->id,
                'chat' => $chat,
            ])->assertHasErrors();

            JournalServer::tool(DeleteAutomationDraftTool::class, ['draft' => $draft->id])->assertHasErrors();
        });

        $this->assertSame(1, AutomationDraft::query()->count());
    }
}
