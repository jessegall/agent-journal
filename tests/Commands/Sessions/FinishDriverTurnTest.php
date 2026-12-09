<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;
use App\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\DriverLifecycle;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnEnd;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The provider ending a turn leaves the generation ready for the next one and settles the turn: exited when it
 * completed, failed when it did not, and of unknown outcome when the provider was lost before it took the prompt; a
 * turn the generation does not run changes nothing.
 */
#[TestsCommand(FinishDriverTurnCommand::class)]
final class FinishDriverTurnTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    use RefreshHookDatabase;

    public function test_a_completed_turn_exits_and_the_generation_waits_for_the_next(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));
        $this->journal->asSystem(new BeginDriverTurnCommand($session->id, $request->id, self::GENERATION));
        $confirm = new ConfirmTurnStartCommand($session->id, $request->id, 'container', self::GENERATION);
        $this->journal->asSystem($confirm);

        $other = new FinishDriverTurnCommand($session->id, 'another-turn', TurnEnd::Completed, self::GENERATION);
        $this->journal->asSystem($other);
        $finish = new FinishDriverTurnCommand($session->id, $request->id, TurnEnd::Completed, self::GENERATION);
        $this->journal->asSystem($finish);

        $turn = $session->turns()->findOrFail($request->id);
        $driver = $session->driver()->firstOrFail();
        $this->assertSame([SessionTurnStatus::Exited, self::GENERATION], [$turn->status, $turn->driver_generation]);
        $this->assertSame([DriverLifecycle::Ready, null], [$driver->lifecycle, $driver->active_turn_id]);
    }

    public function test_a_turn_lost_before_its_prompt_was_taken_ends_with_an_unknown_outcome(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));
        $this->journal->asSystem(new BeginDriverTurnCommand($session->id, $request->id, self::GENERATION));

        $lost = new FinishDriverTurnCommand($session->id, $request->id, TurnEnd::Unknown, self::GENERATION);
        $this->journal->asSystem($lost);

        $turn = $session->turns()->findOrFail($request->id);
        $this->assertSame(SessionTurnStatus::OutcomeUnknown, $turn->status);
        $this->assertFalse($turn->status->isLive());
    }
}
