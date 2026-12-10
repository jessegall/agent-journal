<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\EndAgentSessionTurn\EndAgentSessionTurnCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\TurnStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A turn that ends cleanly leaves the session idle, and one that ends in a fault leaves it failed.
 */
#[TestsCommand(EndAgentSessionTurnCommand::class)]
final class EndAgentSessionTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_clean_end_leaves_the_session_idle_and_a_fault_failed(): void
    {
        $this->journal->owner()->idleAgent('Busy')->startSession('Busy', 'Busy');
        $session = $this->journal->sessionCalled('Busy');

        $this->journal->asSystem(new EndAgentSessionTurnCommand($session->id, false));
        $failed = AgentSessionResolver::one($session->id)->resolve()->turn_status;
        $this->journal->asSystem(new EndAgentSessionTurnCommand($session->id, true));
        $idle = AgentSessionResolver::one($session->id)->resolve()->turn_status;

        $this->assertSame([TurnStatus::Failed, TurnStatus::Idle], [$failed, $idle]);
    }
}
