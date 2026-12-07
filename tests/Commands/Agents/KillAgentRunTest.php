<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\FailAgentRestart\FailAgentRestartCommand;
use App\Agents\Commands\KillAgentRun\KillAgentRunCommand;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\AgentRestart;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\SessionTurn;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\TestCase;

/**
 * Ending the run of a restart's turn that did not stop in time: the restart is stopping from then on, and a restart no
 * longer open asks nothing.
 */
#[TestsCommand(KillAgentRunCommand::class)]
final class KillAgentRunTest extends TestCase
{
    use RefreshHookDatabase;

    private string $agentId;

    private string $restartId;

    protected function setUp(): void
    {
        parent::setUp();

        new AgentContainerRecording()->install();
        $this->journal->owner()->agent('Main');
        $request = TurnRequest::forSession($this->journal->sessionCalled('Main'), 'Go on.', []);
        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));
        $this->agentId = $this->journal->agentCalled('Main')->id;
        $this->restartId = $this->journal->asOwner(new RestartAgentCommand($this->agentId, [RestartSetting::Model]))->get();
    }

    public function test_the_turns_run_is_ended_and_the_restart_is_stopping(): void
    {
        $this->journal->asOwner(new KillAgentRunCommand($this->agentId, $this->restartId));

        $restart = AgentRestart::query()->sole();
        $this->assertSame(RestartStage::Stopping, $restart->stage);
        $this->assertTrue(SessionTurn::query()->findOrFail((string) $restart->turn_id)->wasKilled());
    }

    public function test_a_restart_no_longer_open_ends_no_run(): void
    {
        $this->journal->asOwner(new FailAgentRestartCommand($this->agentId, $this->restartId, 'gone'));

        $this->journal->asOwner(new KillAgentRunCommand($this->agentId, $this->restartId));

        $this->assertNull(AgentRestart::query()->sole()->kill_requested_at);
    }
}
