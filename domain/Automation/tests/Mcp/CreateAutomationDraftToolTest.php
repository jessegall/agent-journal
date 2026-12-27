<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\CreateAutomationDraftTool;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateAutomationDraftTool::class)]
final class CreateAutomationDraftToolTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_a_draft_starts_with_what_is_known_and_the_same_request_gives_it_back(): void
    {
        [$agent] = $this->workingHome();

        $fields = [
            'requestKey' => 'morning',
            'trigger' => self::completeFields()['trigger'],
        ];

        $this->asActor($agent, static function () use ($fields): void {
            JournalServer::tool(CreateAutomationDraftTool::class, $fields)
                ->assertHasNoErrors()
                ->assertSee(['action.key', 'upcomingTriggerTimes', '2027-02-01T']);

            JournalServer::tool(CreateAutomationDraftTool::class, $fields)->assertHasNoErrors();
        });

        $this->assertSame(1, AutomationDraft::query()->count());
    }
}
