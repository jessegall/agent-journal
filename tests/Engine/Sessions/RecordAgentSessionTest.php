<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(RecordAgentSessionCommand::class)]
final class RecordAgentSessionTest extends EngineTestCase
{
    public function test_the_session_is_kept_for_the_agent_on_the_driver(): void
    {
        $actorId = $this->actor()->getKey();

        $this->dispatch(new RecordAgentSessionCommand($actorId, StreamJsonDriver::class, 'session-one'));

        $session = AgentSession::query()->firstOrFail();

        $this->assertSame([
            $actorId,
            StreamJsonDriver::class,
            'session-one',
        ], [
            $session->actor_id,
            $session->driver,
            $session->provider_session_id,
        ]);
    }

    public function test_a_newer_session_of_the_same_agent_and_driver_replaces_the_older_one(): void
    {
        $actorId = $this->actor()->getKey();

        $this->dispatch(new RecordAgentSessionCommand($actorId, StreamJsonDriver::class, 'session-one'));
        $this->dispatch(new RecordAgentSessionCommand($actorId, StreamJsonDriver::class, 'session-two'));

        $this->assertSame(['session-two'], AgentSession::query()->get()->pluck('provider_session_id')->all());
    }
}
