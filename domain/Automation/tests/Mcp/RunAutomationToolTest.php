<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\FinishCheck\FinishCheckCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Mcp\Tools\ReadAutomationTool;
use Domain\Automation\Mcp\Tools\RunAutomationTool;
use Domain\Automation\Mcp\Tools\UpdateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunAutomationTool::class)]
final class RunAutomationToolTest extends EngineTestCase
{
    use MakesAutomations;
    use UsesAutomationTools;

    public function test_an_agent_runs_the_automation_at_once_with_one_effect_per_key(): void
    {
        [$agent, $home] = $this->workingHome();

        Queue::fake([DeliverMessage::class, MentionLinker::class]);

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
        Queue::assertPushed(DeliverMessage::class, 1);
    }

    public function test_a_user_created_action_outside_the_chat_cannot_be_run_through_the_tool(): void
    {
        [$agent, $home] = $this->workingHome();

        $data = CreateAutomationData::validateAndCreate([
            ...self::definition(),
            'place' => "inbox:{$home}",
            'action' => [
                'key' => 'desks.note',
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

    public function test_one_in_another_chat_runs_at_once_only_after_the_user_approved_it(): void
    {
        [$agent, , $user] = $this->workingHome();
        $chat = $this->chatOf($user);
        $automation = $this->createdIn($chat, $agent);

        Queue::fake([DeliverMessage::class, MentionLinker::class]);

        $run = static fn (int $version) => JournalServer::tool(RunAutomationTool::class, [
            'automation' => $automation->id,
            'chat' => $chat,
            'version' => $version,
            'requestKey' => 'now',
        ]);

        $this->asActor($agent, static fn () => $run($automation->version)
            ->assertHasErrors([__('automation.refused.decision_required')]));

        $approved = $this->decided($automation, $user, true);

        $this->asActor($agent, static fn () => $run($approved->version)->assertHasNoErrors());

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $chat,
            'body' => 'Check the release.',
        ]);
    }

    public function test_an_approved_check_runs_by_hand_and_its_result_can_be_read_also_when_it_passes(): void
    {
        Queue::fake([PerformCheck::class]);

        [$agent, , $user] = $this->workingHome();
        $trigger = [
            'type' => 'check',
            'explanation' => 'Looks and changes nothing.',
            'target' => $this->sharedDesk(),
            'command' => 'npm test',
            'everyMinutes' => 0,
        ];

        $this->asActor($agent, static function () use ($trigger): void {
            JournalServer::tool(CreateAutomationTool::class, [...self::creation(), 'trigger' => $trigger])
                ->assertHasNoErrors();
        });

        $check = $this->decided(Automation::query()->sole(), $user, true);

        $this->asActor($agent, static function () use ($check, $trigger): void {
            JournalServer::tool(UpdateAutomationTool::class, [
                ...self::definition(),
                'automation' => $check->id,
                'version' => $check->version,
                'title' => 'Another name',
                'trigger' => $trigger,
            ])->assertHasNoErrors();
        });

        $check->refresh();

        $this->assertSame('Another name', $check->title);
        $this->assertSame(ReachDecision::Approved, $check->decision);

        $this->asActor($agent, static function () use ($check): void {
            JournalServer::tool(RunAutomationTool::class, [
                'automation' => $check->id,
                'version' => $check->version,
                'requestKey' => 'by-hand',
            ])->assertHasNoErrors()->assertSee(__('automation.mcp.tools.run.check_started'));
        });

        Queue::assertPushed(PerformCheck::class, 1);

        $check->refresh();
        $result = CheckResultData::exited(0, 'all is well');
        $attempt = $check->check_attempt->get();
        $this->dispatch(new FinishCheckCommand($check->id, $attempt, $check->edited_version, $result, manual: true));

        $this->asActor($agent, static function () use ($check): void {
            JournalServer::tool(ReadAutomationTool::class, ['automation' => $check->id])
                ->assertSee('all is well')
                ->assertSee('exitCode');
        });
    }
}
