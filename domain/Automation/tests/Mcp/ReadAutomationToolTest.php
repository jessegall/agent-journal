<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Carbon\CarbonImmutable;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckStateData;
use Domain\Automation\Mcp\Tools\ReadAutomationTool;
use Domain\Automation\Mcp\Tools\RunAutomationTool;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadAutomationTool::class)]
final class ReadAutomationToolTest extends EngineTestCase
{
    use SeedsInbox;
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

    #[WritesRecords('a check result that only a shell would give')]
    public function test_an_agent_reads_the_action_the_latest_run_and_the_latest_check(): void
    {
        Queue::fake([DeliverMessage::class, MentionLinker::class]);

        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(RunAutomationTool::class, [
                'automation' => $automation->id,
                'version' => $automation->version,
                'requestKey' => 'now',
            ])->assertHasNoErrors();
        });

        $result = CheckResultData::exited(1, 'failed');

        $automation->refresh();

        $automation->forceFill(['check_state' => CheckStateData::endedAt(CarbonImmutable::now(), $result)])->save();

        $run = AutomationRun::query()->sole();

        $action = json_encode([
            'key' => 'chat.send_message',
            'input' => $automation->action->input,
        ]);

        $lastRun = json_encode([
            'id' => $run->id,
            'cause' => $run->cause->value,
            'status' => $run->status->value,
            'scheduledAt' => $run->scheduled_at->toIso8601String(),
            'reason' => $run->reason->getOrElse(null),
            'receipt' => $run->receipt->getOrElse(null),
        ]);

        $lastCheck = json_encode([
            'at' => CarbonImmutable::now()->toIso8601String(),
            'status' => $result->status->value,
            'exitCode' => 1,
            'reason' => '',
            'output' => 'failed',
        ]);

        $this->asActor($agent, static function () use ($automation, $action, $lastRun, $lastCheck): void {
            JournalServer::tool(ReadAutomationTool::class, ['automation' => $automation->id])
                ->assertHasNoErrors()
                ->assertSee(["\"action\":{$action}", "\"lastRun\":{$lastRun}", "\"lastCheck\":{$lastCheck}"]);
        });
    }

    public function test_the_same_agent_cannot_read_the_automation_after_moving_to_another_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);
        $other = $this->openInbox('Other', [$agent]);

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
