<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Exceptions\StartRefused;
use App\Resolvers\Agents\AgentSessionResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner stops a running agent: its live session is asked to depart; an agent with no session is refused.
 */
#[TestsCommand(StopAgentCommand::class)]
final class StopAgentTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Idle')->idleAgent('Busy')->startSession('Busy', 'Busy');
    }

    public function test_the_live_session_gets_a_departure_request(): void
    {
        $session = $this->journal->sessionCalled('Busy');

        $this->journal->asOwner(new StopAgentCommand($session->agent_id));

        $this->assertNotNull(AgentSessionResolver::one($session->id)->resolve()->departure_requested_at);
    }

    public function test_an_agent_with_no_session_is_refused(): void
    {
        $idleId = $this->journal->agentCalled('Idle')->id;
        $session = $this->journal->sessionCalled('Busy');
        $ofIdle = fn () => $this->journal->asOwner(new StopAgentCommand($idleId));

        $this->assertThrows($ofIdle, StartRefused::class);
        $this->assertNull(AgentSessionResolver::one($session->id)->resolve()->departure_requested_at);
    }
}
