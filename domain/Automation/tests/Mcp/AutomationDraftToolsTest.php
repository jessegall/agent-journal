<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Mcp\Tools\CreateAutomationDraftTool;
use Domain\Automation\Mcp\Tools\DeleteAutomationDraftTool;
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
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateAutomationDraftTool::class)]
#[ToolTest(DeleteAutomationDraftTool::class)]
#[ToolTest(IndexAutomationDraftsTool::class)]
#[ToolTest(RunAutomationDraftTool::class)]
#[ToolTest(TurnOnAutomationDraftTool::class)]
#[ToolTest(UpdateAutomationDraftTool::class)]
final class AutomationDraftToolsTest extends EngineTestCase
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
            ])->assertHasNoErrors();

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

    public function test_a_draft_in_another_chat_of_its_user_waits_for_that_user_once_it_is_turned_on(): void
    {
        [$agent, , $user] = $this->workingHome();

        $chat = $this->chatOf($user);

        $this->asActor($agent, static function () use ($chat): void {
            JournalServer::tool(CreateAutomationDraftTool::class, [
                ...self::completeFields(),
                'requestKey' => 'elsewhere',
                'chat' => $chat,
            ])->assertHasNoErrors();

            JournalServer::tool(TurnOnAutomationDraftTool::class, [
                'draft' => AutomationDraft::query()->sole()->id,
                'chat' => $chat,
                'version' => 1,
            ])->assertHasNoErrors();
        });

        $automation = Automation::query()->sole();

        $this->assertSame(
            [ReachDecision::Pending, AutomationStatus::NeedsYou],
            [$automation->decision, $automation->status],
        );
    }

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
