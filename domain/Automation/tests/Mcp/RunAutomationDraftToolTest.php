<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\CreateAutomationDraftTool;
use Domain\Automation\Mcp\Tools\RunAutomationDraftTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunAutomationDraftTool::class)]
final class RunAutomationDraftToolTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_a_try_does_the_work_once_and_turns_nothing_on(): void
    {
        [$agent, $home] = $this->workingHome();

        Queue::fake([DeliverMessage::class, MentionLinker::class]);

        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationDraftTool::class, [
                ...self::completeFields(),
                'requestKey' => 'morning',
            ])->assertHasNoErrors();

            JournalServer::tool(RunAutomationDraftTool::class, [
                'draft' => AutomationDraft::query()->sole()->id,
                'version' => 1,
                'requestKey' => 'try',
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $home,
            'body' => 'Good morning',
        ]);

        $this->assertSame(0, Automation::offeredQuery()->count());
    }
}
