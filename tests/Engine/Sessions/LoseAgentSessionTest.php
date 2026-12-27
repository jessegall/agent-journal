<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Commands\LoseAgentSession\LoseAgentSessionCommand;
use App\Engine\Sessions\Events\AgentSessionLost;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsAgentSessions;

#[TestSubject(LoseAgentSessionCommand::class)]
final class LoseAgentSessionTest extends EngineTestCase
{
    use SeedsAgentSessions;

    public function test_the_session_goes_and_its_agent_is_named(): void
    {
        $actor = $this->actor();
        $sessionId = $this->sessionOf($actor)->id;

        $this->recordEvents();

        $this->dispatch(new LoseAgentSessionCommand($sessionId));

        $this->assertDatabaseMissing('agent_sessions', ['id' => $sessionId]);

        $this->assertRaised(
            AgentSessionLost::class,
            static fn (AgentSessionLost $lost): bool => $lost->actorId === $actor->actorId(),
        );
    }
}
