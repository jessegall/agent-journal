<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Deprecated\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\RemoveStoppingDrivers\RemoveStoppingDriversCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Commands\StopLeftBehindDrivers\StopLeftBehindDriversCommand;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Docker\AgentContainerRecording;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A new driver owner stops every driver a previous owner left running and fails the turn it ran; its removal pass then
 * removes the container. A driver already stopped stays as it is.
 */
#[TestsCommand(StopLeftBehindDriversCommand::class)]
final class StopLeftBehindDriversTest extends TestCase
{
    use RefreshHookDatabase;

    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    public function test_a_running_driver_stops_and_its_turn_fails_and_a_stopped_one_stays(): void
    {
        Queue::fake();
        new AgentContainerRecording()->install();
        $this->journal->owner()->agent('Writer')->agent('Reader');
        $session = $this->journal->sessionOf('Writer');
        $stopped = $this->journal->sessionOf('Reader');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));
        $this->journal->asSystem(new BeginDriverTurnCommand($session->id, $request->id, self::GENERATION));
        $confirm = new ConfirmTurnStartCommand($session->id, $request->id, 'container', self::GENERATION);
        $this->journal->asSystem($confirm);
        $this->journal->asSystem(new StartSessionDriverCommand($stopped->id, self::GENERATION));
        $this->journal->asSystem(new StopSessionDriverCommand($stopped->id, self::GENERATION));
        $this->journal->asSystem(new RemoveStoppingDriversCommand());

        $this->journal->asSystem(new StopLeftBehindDriversCommand());

        $driver = $session->driver()->firstOrFail();
        $turn = $session->turns()->findOrFail($request->id);
        $this->assertSame([DriverLifecycle::Stopping, SessionTurnStatus::Failed], [$driver->lifecycle, $turn->status]);
        $this->assertSame(DriverLifecycle::Stopped, $stopped->driver()->firstOrFail()->lifecycle);
    }
}
