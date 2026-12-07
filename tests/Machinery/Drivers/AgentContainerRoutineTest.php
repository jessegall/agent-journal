<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Agents\Commands\AcceptTurnPrompt\AcceptTurnPromptCommand;
use App\Agents\Commands\BindAgentContainer\BindAgentContainerCommand;
use App\Agents\Commands\ClaimContainerStart\ClaimContainerStartCommand;
use App\Agents\Commands\QueueTurn\QueueTurnCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Jobs\WatchTurn;
use App\Agents\TurnStartService;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\RoutineRunner;
use App\Drivers\Routines\AgentContainerRoutine;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\Bus\Routines\SlotInterrupted;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\TestCase;

#[TestsMachinery(AgentContainerRoutine::class)]
final class AgentContainerRoutineTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = [
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::Temporary);

        config([
            'routines.enabled' => true,
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        Queue::fake();
    }

    public function test_dispatch_binds_and_claims_before_start_and_watch_turn_keeps_settlement(): void
    {
        $request = $this->reserve();
        $token = $this->app->make(TurnTokenFactory::class)->make($this->turn($request));
        $recording = new AgentContainerRecording(
            beforeStart: fn () => $this->assertNotNull($this->turn($request)->start_claimed_at),
            afterCreate: function (Request $sent) use ($token): void {
                $this->assertContains("JOURNAL_TOKEN={$token}", $sent->data()['Env']);
                $this->assertSame(2_000_000_000, data_get($sent->data(), 'HostConfig.NanoCpus'));
                $this->assertSame(4_000_000_000, data_get($sent->data(), 'HostConfig.Memory'));
            },
        );
        $recording->install();

        $run = $this->submit($request);
        $this->resume($run);
        $this->resume($run);

        $this->assertSame(SessionTurnStatus::Running, $this->turn($request)->status);
        $this->assertSame(AgentContainerRecording::CONTAINER, $this->turn($request)->container_id);
        $this->assertSame(1, $recording->creates);
        $this->assertSame(1, $recording->starts);
        $this->assertSame(0, $recording->removals);
        $this->assertDatabaseHas('workflows', ['id' => $run, 'status' => RoutineStatus::Completed->value]);
        Queue::assertPushed(WatchTurn::class, 1);
    }

    public function test_stop_before_bind_records_false_and_never_sends_start(): void
    {
        $request = $this->reserve();
        $session = $this->journal->sessionOf('Writer');
        $recording = new AgentContainerRecording(
            afterCreate: fn () => $this->journal->asOwner(new StopAgentCommand($session->agent_id)),
        );
        $recording->install();

        $run = $this->submit($request);
        $this->resume($run);

        $this->assertSame(0, $recording->starts);
        $this->assertSame(1, $recording->removals);
        $this->assertDatabaseHas('workflows', ['id' => $run, 'status' => RoutineStatus::Failed->value]);
        $this->assertDatabaseHas('workflow_history', ['request_type' => 'bind-agent-container', 'result->value' => false]);
    }

    public function test_a_false_claim_preserves_the_exact_bound_container(): void
    {
        $request = $this->reserve();
        $recording = new AgentContainerRecording(afterCreate: fn () => $this->claimFromAnotherWorker($request));
        $recording->install();

        $run = $this->submit($request);
        $this->resume($run);

        $this->assertSame(0, $recording->starts);
        $this->assertSame(0, $recording->removals);
        $this->assertDatabaseHas('workflows', ['id' => $run, 'status' => RoutineStatus::Blocked->value]);
        $this->assertDatabaseHas('workflow_history', ['request_type' => 'start-claimed-container', 'result->value' => false]);
    }

    public function test_a_crash_after_claim_and_before_send_never_reissues_the_start(): void
    {
        $request = $this->reserve();
        $canInterrupt = true;
        $recording = new AgentContainerRecording(beforeInspection: function () use (&$canInterrupt, $request): void {
            if ($canInterrupt && $this->turn($request)->start_claimed_at !== null) {
                $canInterrupt = false;

                throw new SlotInterrupted();
            }
        });
        $recording->install();

        $run = $this->submit($request);
        $this->assertThrows(fn () => $this->resume($run), SlotInterrupted::class);
        $this->resume($run);

        $this->assertSame(0, $recording->starts);
        $this->assertSame(0, $recording->removals);
        $this->assertDatabaseHas('workflows', ['id' => $run, 'status' => RoutineStatus::Blocked->value]);
    }

    public function test_false_confirmation_after_prompt_acceptance_preserves_the_transferred_container(): void
    {
        $request = $this->reserve();
        $session = $this->journal->sessionOf('Writer');
        $recording = new AgentContainerRecording(beforeStart: function () use ($request, $session): void {
            $accept = new AcceptTurnPromptCommand($session->id, $request->id, $request->prompt);
            $this->journal->asOwner($accept);
            $this->journal->asOwner(new StopAgentCommand($session->agent_id));
        });
        $recording->install();

        $run = $this->submit($request);
        $this->resume($run);
        $this->resume($run);

        $this->assertNotNull($this->turn($request)->prompt_accepted_at);
        $this->assertSame(1, $recording->starts);
        $this->assertSame(0, $recording->removals);
        $this->assertDatabaseHas('workflow_history', ['request_type' => 'confirm-turn-start', 'result->value' => false]);
    }

    private function reserve(): TurnRequest
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Continue.', []);
        $this->journal->asOwner(new QueueTurnCommand($request));
        $this->journal->asSystem(new StartTurnCommand($request));

        return $request;
    }

    private function submit(TurnRequest $request): string
    {
        $this->app->make(TurnStartService::class)->startReserved($request->id);
        $queued = Queue::pushed(ResumeRoutine::class)->first();
        $this->assertInstanceOf(ResumeRoutine::class, $queued);

        return $queued->runId;
    }

    private function resume(string $run): void
    {
        $this->app->make(RoutineRunner::class)->resume($run);
    }

    private function turn(TurnRequest $request): SessionTurn
    {
        return AgentSessionResolver::one($request->sessionId)->resolve()->turns()->findOrFail($request->id);
    }

    private function claimFromAnotherWorker(TurnRequest $request): void
    {
        $bind = new BindAgentContainerCommand($request->sessionId, $request->id, AgentContainerRecording::CONTAINER);
        $claim = new ClaimContainerStartCommand($request->sessionId, $request->id, AgentContainerRecording::CONTAINER);
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn preparation', $bind);
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn preparation', $claim);
    }
}
