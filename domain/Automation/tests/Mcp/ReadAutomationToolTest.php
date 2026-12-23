<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Mcp\Tools\ReadAutomationTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadAutomationTool::class)]
final class ReadAutomationToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_an_agent_reads_its_definition_by_id(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(ReadAutomationTool::class, ['automation' => $automation->id])
                ->assertHasNoErrors()->assertSee(['"limit":"hourly"', '"version":1', 'chat.send_message']);
        });
    }

    public function test_the_same_agent_cannot_read_the_automation_after_moving_to_another_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$agent]);

        $this->workInRun($agent, $other->id);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(ReadAutomationTool::class, ['automation' => $automation->id])
                ->assertHasErrors([__('core.policy.unavailable')]);
        });
    }

    public function test_an_automation_in_another_chat_says_who_made_it(): void
    {
        [$agent, , $user] = $this->workingHome();
        $chat = $this->chatOf($user);
        $automation = $this->createdIn($chat, $agent);

        $this->asActor($agent, static function () use ($agent, $automation, $chat): void {
            JournalServer::tool(ReadAutomationTool::class, [
                'automation' => $automation->id,
                'chat' => $chat,
            ])->assertHasNoErrors()->assertSee([$agent->name(), "inbox:{$chat}", '"status":"needs_you"']);
        });
    }
}
