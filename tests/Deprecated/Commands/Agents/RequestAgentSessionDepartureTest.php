<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Asking a session to leave records when, and asking again keeps the first time.
 */
#[TestsCommand(RequestAgentSessionDepartureCommand::class)]
final class RequestAgentSessionDepartureTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_first_request_is_kept(): void
    {
        $this->journal->owner()->idleAgent('Busy')->startSession('Busy', 'Busy');
        $session = $this->journal->sessionCalled('Busy');

        $this->journal->asSystem(new RequestAgentSessionDepartureCommand($session->id));
        $first = AgentSessionResolver::one($session->id)->resolve()->departure_requested_at;
        $this->travel(5)->minutes();
        $this->journal->asSystem(new RequestAgentSessionDepartureCommand($session->id));

        $this->assertNotNull($first);
        $this->assertEquals($first, AgentSessionResolver::one($session->id)->resolve()->departure_requested_at);
    }
}
