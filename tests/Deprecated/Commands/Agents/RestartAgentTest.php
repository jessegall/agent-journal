<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\AgentRestart;
use App\Sessions\Data\TurnRequest;
use PhpOption\Option;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A running agent whose settings changed restarts: while a turn runs the restart waits for it, a second change joins
 * the open restart, an idle session takes the settings at once, and an agent with no session restarts nothing.
 */
#[TestsCommand(RestartAgentCommand::class)]
final class RestartAgentTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main');
    }

    public function test_a_running_turn_makes_the_restart_wait_for_it(): void
    {
        $this->admitTurn();

        $this->restartWith(RestartSetting::Model);

        $restart = AgentRestart::query()->sole();
        $this->assertSame(
            [RestartStage::Waiting, $this->journal->sessionCalled('Main')->id],
            [$restart->stage, $restart->session_id],
        );
        $this->assertNotNull($restart->turn_id);
    }

    public function test_a_second_change_joins_the_open_restart(): void
    {
        $this->admitTurn();

        $first = $this->restartWith(RestartSetting::Model)->get();
        $second = $this->restartWith(RestartSetting::Projects)->get();

        $this->assertSame($first, $second);
        $this->assertEquals(
            [RestartSetting::Model, RestartSetting::Projects],
            AgentRestart::query()->sole()->settings->all(),
        );
    }

    public function test_an_idle_session_takes_the_settings_at_once(): void
    {
        $this->restartWith(RestartSetting::Effort);

        $this->assertSame(RestartStage::Restarted, AgentRestart::query()->sole()->stage);
    }

    public function test_an_agent_without_a_session_restarts_nothing(): void
    {
        $this->journal->asOwner(new StopAgentCommand($this->journal->agentCalled('Main')->id));

        $this->assertTrue($this->restartWith(RestartSetting::Model)->isEmpty());
        $this->assertSame(0, AgentRestart::query()->count());
    }

    /**
     * @return Option<string>
     */
    private function restartWith(RestartSetting $setting): Option
    {
        return $this->journal->asOwner(new RestartAgentCommand($this->journal->agentCalled('Main')->id, [$setting]));
    }

    private function admitTurn(): void
    {
        $request = TurnRequest::forSession($this->journal->sessionCalled('Main'), 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');
    }
}
