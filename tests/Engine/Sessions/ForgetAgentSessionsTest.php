<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\ForgetAgentSessions\ForgetAgentSessionsCommand;
use App\Engine\Sessions\Events\AgentSessionForgotten;
use App\Engine\Sessions\Models\AgentSession;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ForgetAgentSessionsCommand::class)]
final class ForgetAgentSessionsTest extends EngineTestCase
{
    public function test_the_sessions_of_one_agent_are_forgotten_on_every_driver(): void
    {
        $agent = $this->actor();

        $this->recordSession($agent, StreamJsonDriver::class, 'claude-1', None::create());
        $this->recordSession($agent, ExecDriver::class, 'codex-1', None::create());
        $this->recordEvents();

        $this->dispatch(new ForgetAgentSessionsCommand('01JACTORAAAAAAAAAAAAAAAAAA'));
        $this->assertSame(2, AgentSession::query()->count());

        $this->dispatch(new ForgetAgentSessionsCommand($agent->actorId()));
        $this->assertSame(0, AgentSession::query()->count());
        $this->assertRaised(AgentSessionForgotten::class);
    }
}
