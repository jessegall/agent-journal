<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Sessions\Commands\FinishSessionStop\FinishSessionStopCommand;
use App\Sessions\Jobs\StopDepartingSession;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(FinishSessionStopCommand::class)]
final class FinishSessionStopTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_only_an_admitted_departure_can_end_the_session(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $finish = new FinishSessionStopCommand($session->id);

        $this->journal->asSystem($finish);
        $this->assertTrue($session->refresh()->isActive());

        $this->journal->asOwner(new StopAgentCommand($session->agent_id));
        Queue::assertPushed(StopDepartingSession::class);
        $this->assertTrue($session->refresh()->isDeparting());
        $this->journal->asSystem($finish);
        $endedAt = $session->refresh()->ended_at;

        $this->assertFalse($session->isActive());
        $this->journal->asSystem($finish);
        $this->assertEquals($endedAt, $session->refresh()->ended_at);
    }
}
