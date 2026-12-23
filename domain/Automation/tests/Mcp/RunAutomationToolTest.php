<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Mcp\Tools\RunAutomationTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(RunAutomationTool::class)]
final class RunAutomationToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_an_agent_runs_the_automation_at_once_with_one_effect_per_key(): void
    {
        [$agent, $home] = $this->workingHome();

        Queue::fake([ReplyToMessage::class]);

        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            $arguments = [
                'automation' => $automation->id,
                'version' => $automation->version,
                'requestKey' => 'now',
            ];

            JournalServer::tool(RunAutomationTool::class, $arguments)->assertHasNoErrors();
            JournalServer::tool(RunAutomationTool::class, $arguments)->assertHasNoErrors();
        });

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $home,
            'body' => 'Check the release.',
        ]);

        $this->assertDatabaseCount('automation_runs', 1);
    }

    public function test_a_user_created_action_outside_the_chat_cannot_be_run_through_the_tool(): void
    {
        [$agent, $home] = $this->workingHome();

        $data = CreateAutomationData::validateAndCreate([
            ...self::definition(),
            'place' => "inbox:{$home}",
            'action' => [
                'key' => 'notifications.create',
                'input' => ['text' => 'Check the release.'],
            ],
        ]);

        $automation = $this->dispatch(new CreateAutomationCommand($data));

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(RunAutomationTool::class, [
                'automation' => $automation->id,
                'version' => $automation->version,
                'requestKey' => 'now',
            ])->assertHasErrors([__('automation.refused.outside_home')]);
        });

        $this->assertDatabaseCount('automation_runs', 0);
    }
}
