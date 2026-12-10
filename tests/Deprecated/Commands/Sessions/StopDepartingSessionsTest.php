<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Deprecated\Sessions\Commands\StopDepartingSessions\StopDepartingSessionsCommand;
use App\Deprecated\Sessions\Jobs\StopDepartingSession;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The schedule queues the driver stop of a departing session again, and leaves a session that is not departing.
 */
#[TestsCommand(StopDepartingSessionsCommand::class)]
final class StopDepartingSessionsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_departing_session_has_its_stop_queued(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        Queue::fake();
        $this->journal->asSystem(new RequestAgentSessionDepartureCommand($session->id));
        Queue::fake();

        $this->sweep();

        Queue::assertPushed(
            StopDepartingSession::class,
            fn (StopDepartingSession $stop) => $stop->sessionId === $session->id,
        );
    }

    public function test_a_session_that_is_not_departing_is_left(): void
    {
        $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        Queue::fake();

        $this->sweep();

        Queue::assertNotPushed(StopDepartingSession::class);
    }

    private function sweep(): void
    {
        $this->journal->asSystem(new StopDepartingSessionsCommand(), 'departing sessions');
    }
}
