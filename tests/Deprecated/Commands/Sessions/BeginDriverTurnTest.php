<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Deprecated\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Exceptions\DriverNotReady;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A ready generation takes one turn and is busy with it; a second turn while it runs one is refused, so no prompt is
 * written twice.
 */
#[TestsCommand(BeginDriverTurnCommand::class)]
final class BeginDriverTurnTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    private const string TURN = '01K00000000000000000000001';

    private const string SECOND_TURN = '01K00000000000000000000002';

    use RefreshHookDatabase;

    public function test_a_ready_generation_takes_one_turn_and_refuses_another(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));

        $this->journal->asSystem(new BeginDriverTurnCommand($session->id, self::TURN, self::GENERATION));

        $driver = $session->driver()->firstOrFail();
        $this->assertSame([DriverLifecycle::Busy, self::TURN], [$driver->lifecycle, $driver->active_turn_id]);
        $secondTurn = new BeginDriverTurnCommand($session->id, self::SECOND_TURN, self::GENERATION);
        $this->assertThrows(fn () => $this->journal->asSystem($secondTurn), DriverNotReady::class);
    }

    public function test_a_session_departing_takes_no_turn(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));
        $this->journal->asSystem(new RequestAgentSessionDepartureCommand($session->id));

        $begin = new BeginDriverTurnCommand($session->id, self::TURN, self::GENERATION);

        $this->assertThrows(fn () => $this->journal->asSystem($begin), DriverNotReady::class);
        $this->assertSame(DriverLifecycle::Ready, $session->driver()->firstOrFail()->lifecycle);
    }
}
