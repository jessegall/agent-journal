<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\ApplyAgentRestart\ApplyAgentRestartCommand;
use App\Agents\Commands\FailAgentRestart\FailAgentRestartCommand;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Events\AgentRestartApplied;
use App\Agents\Models\AgentRestart;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Events\TurnWorkArrived;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Applying a restart once its turn ended: the agent is woken on its new settings and the restart is done; a restart
 * applied already, or failed, is left as it is.
 */
#[TestsCommand(ApplyAgentRestartCommand::class)]
final class ApplyAgentRestartTest extends TestCase
{
    use RefreshHookDatabase;

    private string $agentId;

    private string $restartId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
        $request = TurnRequest::forSession($this->journal->sessionCalled('Main'), 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');
        $this->agentId = $this->journal->agentCalled('Main')->id;
        $this->restartId = $this->journal->asOwner(
            new RestartAgentCommand($this->agentId, [RestartSetting::Model]),
        )->get();
    }

    public function test_the_stopped_agent_is_woken_and_the_restart_is_done(): void
    {
        Event::fake([TurnWorkArrived::class, AgentRestartApplied::class]);

        $this->journal->asOwner(new ApplyAgentRestartCommand($this->agentId, $this->restartId));

        $this->assertSame(RestartStage::Restarted, AgentRestart::query()->sole()->stage);
        Event::assertDispatched(
            TurnWorkArrived::class,
            fn (TurnWorkArrived $work) => $work->originKey === "notice:restart:{$this->restartId}",
        );
        Event::assertDispatched(AgentRestartApplied::class);
    }

    public function test_a_restart_applied_twice_is_applied_once(): void
    {
        $this->journal->asOwner(new ApplyAgentRestartCommand($this->agentId, $this->restartId));
        $appliedAt = AgentRestart::query()->sole()->applied_at;

        $this->travel(5)->seconds();
        $this->journal->asOwner(new ApplyAgentRestartCommand($this->agentId, $this->restartId));

        $this->assertEquals($appliedAt, AgentRestart::query()->sole()->applied_at);
    }

    public function test_a_failed_restart_is_not_applied(): void
    {
        $this->journal->asOwner(new FailAgentRestartCommand($this->agentId, $this->restartId, 'gone'));

        $this->journal->asOwner(new ApplyAgentRestartCommand($this->agentId, $this->restartId));

        $this->assertSame(RestartStage::Failed, AgentRestart::query()->sole()->stage);
    }
}
