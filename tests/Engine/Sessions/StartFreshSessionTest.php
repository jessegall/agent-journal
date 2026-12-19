<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StartFreshSession\StartFreshSessionCommand;
use App\Engine\Sessions\Data\SessionVersionData;
use App\Engine\Sessions\Events\AgentSessionForgotten;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(StartFreshSessionCommand::class)]
final class StartFreshSessionTest extends EngineTestCase
{
    public function test_the_session_of_one_driver_is_forgotten_and_the_second_kept(): void
    {
        $agent = $this->actor();
        $claude = $this->recordSession($agent, StreamJsonDriver::class, 'claude-1', None::create());

        $this->recordSession($agent, ExecDriver::class, 'codex-1', None::create());
        $this->endOpenRuns();
        $this->recordEvents();

        $this->dispatch(new StartFreshSessionCommand($agent->getKey(), $claude->id, SessionVersionData::from([
            'version' => 1,
        ])));

        $this->assertSame(['codex-1'], AgentSession::query()->pluck('provider_session_id')->all());
        $this->assertRaised(AgentSessionForgotten::class);
    }

    public function test_a_session_that_changed_since_it_was_shown_is_kept(): void
    {
        $agent = $this->actor();
        $session = $this->recordSession($agent, StreamJsonDriver::class, 'claude-1', None::create());

        $this->recordSession($agent, StreamJsonDriver::class, 'claude-2', None::create());

        $this->endOpenRuns();

        $this->assertThrows(
            fn () => $this->dispatch(new StartFreshSessionCommand($agent->getKey(), $session->id, SessionVersionData::from([
                'version' => 1,
            ]))),
            ProgramStartRefused::class,
        );

        $this->assertSame(1, AgentSession::query()->count());
    }

    public function test_a_session_is_kept_while_the_agent_works(): void
    {
        $agent = $this->actor();
        $session = $this->recordSession($agent, StreamJsonDriver::class, 'claude-1', None::create());

        $this->assertThrows(
            fn () => $this->dispatch(new StartFreshSessionCommand($agent->getKey(), $session->id, SessionVersionData::from([
                'version' => 1,
            ]))),
            ProgramStartRefused::class,
        );

        $this->assertSame(1, AgentSession::query()->count());
    }

    /**
     * Ends the runs the sessions were recorded from, as their turns do.
     */
    private function endOpenRuns(): void
    {
        foreach (DriverRun::query()->get() as $run) {
            $this->dispatch(new EndDriverRunCommand($run->id));
        }
    }
}
