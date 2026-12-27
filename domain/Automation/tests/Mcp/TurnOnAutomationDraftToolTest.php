<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Mcp\Tools\CreateAutomationDraftTool;
use Domain\Automation\Mcp\Tools\TurnOnAutomationDraftTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnOnAutomationDraftTool::class)]
final class TurnOnAutomationDraftToolTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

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
}
