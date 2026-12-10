<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\StartAgentSessionTurn\StartAgentSessionTurnCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\TurnStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Starting a session's turn marks the turn as starting.
 */
#[TestsCommand(StartAgentSessionTurnCommand::class)]
final class StartAgentSessionTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_sessions_turn_is_starting(): void
    {
        $this->journal->owner()->idleAgent('Busy')->startSession('Busy', 'Busy');
        $session = $this->journal->sessionCalled('Busy');

        $this->journal->asSystem(new StartAgentSessionTurnCommand($session->id));

        $this->assertSame(TurnStatus::Starting, AgentSessionResolver::one($session->id)->resolve()->turn_status);
    }
}
