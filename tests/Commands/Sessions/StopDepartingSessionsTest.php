<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Commands\StopDepartingSessions\StopDepartingSessionsCommand;
use App\Sessions\Jobs\StopDepartingSession;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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

        Queue::assertPushed(StopDepartingSession::class, fn (StopDepartingSession $stop) => $stop->sessionId === $session->id);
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
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'departing sessions', new StopDepartingSessionsCommand());
    }
}
