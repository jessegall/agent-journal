<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Deprecated\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Deprecated\Sessions\Jobs\StopDepartingSession;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(EndAgentSessionCommand::class)]
final class EndAgentSessionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_only_an_admitted_departure_can_end_the_session(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $finish = new EndAgentSessionCommand($session->id);

        $this->journal->asSystem($finish);
        $this->assertTrue($session->refresh()->isActive());
        Queue::assertNotPushed(StopDepartingSession::class);

        $this->journal->asOwner(new StopAgentCommand($session->agent_id));
        Queue::assertPushed(
            StopDepartingSession::class,
            fn (StopDepartingSession $job) => $job->sessionId === $session->id,
        );
        $this->assertTrue($session->refresh()->isDeparting());
        $this->journal->asSystem($finish);
        $endedAt = $session->refresh()->ended_at;

        $this->assertFalse($session->isActive());
        $this->journal->asSystem($finish);
        $this->assertEquals($endedAt, $session->refresh()->ended_at);
    }
}
