<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Deprecated\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Deprecated\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Enums\TurnFailureCategory;
use App\Deprecated\Sessions\Jobs\StopIdleDriver;
use App\Deprecated\Sessions\Models\SessionDriver;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The provider ending a turn leaves the generation ready for the next one and settles the turn: exited when it
 * completed, failed with its category and reason when it did not, and of unknown outcome when the provider was lost
 * before it took the prompt; a turn the generation does not run changes nothing.
 */
#[TestsCommand(FinishDriverTurnCommand::class)]
final class FinishDriverTurnTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    private const string REASON = 'the provider stdio closed';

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

        $other = new FinishDriverTurnCommand($session->id, 'another-turn', self::GENERATION);
        $this->journal->asSystem($other);
        $finish = new FinishDriverTurnCommand($session->id, $request->id, self::GENERATION);
        $this->journal->asSystem($finish);

        $turn = $session->turns()->findOrFail($request->id);
        $driver = $session->driver()->firstOrFail();
        $this->assertSame([SessionTurnStatus::Exited, self::GENERATION], [$turn->status, $turn->driver_generation]);
        $this->assertSame([DriverLifecycle::Ready, null], [$driver->lifecycle, $driver->active_turn_id]);
        Queue::assertPushed(StopIdleDriver::class, fn (StopIdleDriver $stop) => $this->isStopAt($stop, $driver));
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

        $failure = TurnFailure::driverLost(self::REASON)->asOutcomeUnknown();
        $lost = new FinishDriverTurnCommand($session->id, $request->id, self::GENERATION, $failure);
        $this->journal->asSystem($lost);

        $turn = $session->turns()->findOrFail($request->id);
        $this->assertSame(
            [SessionTurnStatus::OutcomeUnknown, TurnFailureCategory::OutcomeUnknown],
            [$turn->status, $turn->failure?->category],
        );
        $this->assertFalse($turn->status->isLive());
    }

    public function test_a_turn_the_provider_failed_keeps_its_category_and_its_reason_cut_to_the_limit(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));
        $this->journal->asSystem(new BeginDriverTurnCommand($session->id, $request->id, self::GENERATION));
        $longReason = str_repeat('x', TurnFailure::REASON_CHARACTER_LIMIT + 40);

        $failure = TurnFailure::providerFailed($longReason);
        $failed = new FinishDriverTurnCommand($session->id, $request->id, self::GENERATION, $failure);
        $this->journal->asSystem($failed);

        $turn = $session->turns()->findOrFail($request->id);
        $keptReason = str_repeat('x', TurnFailure::REASON_CHARACTER_LIMIT);
        $this->assertSame(
            [SessionTurnStatus::Failed, TurnFailureCategory::ProviderFailed, $keptReason],
            [$turn->status, $turn->failure?->category, $turn->failure?->reason],
        );
    }

    private function isStopAt(StopIdleDriver $stop, SessionDriver $driver): bool
    {
        $deadline = $driver->idle_due_at?->toIso8601String();

        return $stop->idleDeadline === $deadline && $stop->delay == $driver->idle_due_at;
    }
}
