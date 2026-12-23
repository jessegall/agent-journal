<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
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
        [$agent] = $this->workingHome();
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
        [$agent] = $this->workingHome();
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

    public function test_in_a_chat_it_is_not_in_an_agent_deletes_what_it_made_and_nothing_else(): void
    {
        [$agent, , $user] = $this->workingHome();
        $chat = $this->chatOf($user);
        $own = $this->createdIn($chat, $agent);

        $values = CreateAutomationData::validateAndCreate([
            ...self::definition(),
            'place' => "inbox:{$chat}",
        ]);

        $other = $this->asActor($user, fn () => $this->dispatch(new CreateAutomationCommand($values)));

        $this->asActor($agent, static function () use ($chat, $other, $own): void {
            JournalServer::tool(DeleteAutomationTool::class, [
                'automation' => $other->id,
                'chat' => $chat,
                'version' => $other->version,
            ])->assertHasErrors([__('core.policy.unavailable')]);

            JournalServer::tool(DeleteAutomationTool::class, [
                'automation' => $own->id,
                'chat' => $chat,
                'version' => $own->version,
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('automations', ['id' => $other->id]);
        $this->assertDatabaseMissing('automations', ['id' => $own->id]);
    }
}
