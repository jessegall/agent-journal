<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ApplyAgentRestart\ApplyAgentRestartCommand;
use App\Agents\Commands\FailAgentRestart\FailAgentRestartCommand;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\AgentRestart;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Data\TurnRequest;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Failing a restart keeps its reason, and a restart that was applied already stays applied.
 */
#[TestsCommand(FailAgentRestartCommand::class)]
final class FailAgentRestartTest extends TestCase
{
    use RefreshHookDatabase;

    private string $agentId;

    private string $restartId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
        $request = TurnRequest::forSession($this->journal->sessionCalled('Main'), 'Go on.', []);
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));
        $this->agentId = $this->journal->agentCalled('Main')->id;
        $this->restartId = $this->journal->asOwner(new RestartAgentCommand($this->agentId, [RestartSetting::Model]))->get();
    }

    public function test_the_restart_fails_with_its_reason(): void
    {
        $this->journal->asOwner(new FailAgentRestartCommand($this->agentId, $this->restartId, 'gone'));

        $restart = AgentRestart::query()->sole();
        $this->assertSame([RestartStage::Failed, 'gone'], [$restart->stage, $restart->failure]);
    }

    public function test_an_applied_restart_stays_applied(): void
    {
        $this->journal->asOwner(new ApplyAgentRestartCommand($this->agentId, $this->restartId));

        $this->journal->asOwner(new FailAgentRestartCommand($this->agentId, $this->restartId, 'gone'));

        $this->assertSame(RestartStage::Restarted, AgentRestart::query()->sole()->stage);
    }
}
