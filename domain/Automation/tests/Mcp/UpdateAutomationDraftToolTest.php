<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Mcp\Tools\CreateAutomationDraftTool;
use Domain\Automation\Mcp\Tools\IndexAutomationDraftsTool;
use Domain\Automation\Mcp\Tools\RunAutomationDraftTool;
use Domain\Automation\Mcp\Tools\TurnOnAutomationDraftTool;
use Domain\Automation\Mcp\Tools\UpdateAutomationDraftTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateAutomationDraftTool::class)]
final class UpdateAutomationDraftToolTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_an_agent_fills_in_a_draft_step_by_step_tries_it_and_turns_it_on(): void
    {
        [$agent, $home] = $this->workingHome();

        Queue::fake([ReplyToMessage::class]);

        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationDraftTool::class, [
                'requestKey' => 'morning',
                'trigger' => self::completeFields()['trigger'],
            ])->assertHasNoErrors()->assertSee(['action.key', 'upcomingTriggerTimes', '2027-02-01T']);

            $draft = AutomationDraft::query()->sole();

            JournalServer::tool(UpdateAutomationDraftTool::class, [
                'draft' => $draft->id,
                'action' => self::completeFields()['action'],
            ])->assertHasNoErrors()->assertSee([
                "{\"id\":\"{$draft->id}\",\"version\":2,",
                '"left":[],"upcomingTriggerTimes":[{',
            ]);

            JournalServer::tool(IndexAutomationDraftsTool::class)
                ->assertHasNoErrors()
                ->assertSee(['Good morning', '2027-02-01T10:00']);

            JournalServer::tool(RunAutomationDraftTool::class, [
                'draft' => $draft->id,
                'version' => 2,
                'requestKey' => 'try',
            ])->assertHasNoErrors();

            JournalServer::tool(TurnOnAutomationDraftTool::class, [
                'draft' => $draft->id,
                'version' => 2,
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $home,
            'body' => 'Good morning',
        ]);

        $this->assertSame(AutomationStatus::On, Automation::query()->sole()->status);
    }
}
