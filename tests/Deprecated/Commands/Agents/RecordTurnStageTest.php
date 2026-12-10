<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RecordTurnStage\RecordTurnStageCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnStage;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A stage the driver reports keeps the moment the turn first reached it; reporting it again changes nothing, and a
 * turn the session does not have is left alone.
 */
#[TestsCommand(RecordTurnStageCommand::class)]
final class RecordTurnStageTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_stage_keeps_the_moment_the_turn_first_reached_it(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $turn = $session->createSessionTurn(TurnRequest::forSession($session, 'Go on.', []));
        $readyAt = CarbonImmutable::parse('2026-12-09 10:00:00');
        $this->travelTo($readyAt);

        $this->journal->asSystem(new RecordTurnStageCommand($session->id, $turn->id, TurnStage::DriverReady));
        $this->travel(5)->minutes();
        $this->journal->asSystem(new RecordTurnStageCommand($session->id, $turn->id, TurnStage::DriverReady));
        $this->journal->asSystem(new RecordTurnStageCommand($session->id, $turn->id, TurnStage::ReplyDelivered));

        $turn->refresh();
        $this->assertTrue($readyAt->equalTo($turn->driver_ready_at));
        $this->assertTrue($readyAt->addMinutes(5)->equalTo($turn->reply_delivered_at));
    }

    public function test_a_turn_the_session_does_not_have_is_left_alone(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');

        $this->journal->asSystem(new RecordTurnStageCommand($session->id, 'missing-turn', TurnStage::DriverReady));

        $this->assertSame(0, $session->turns()->whereNotNull('driver_ready_at')->count());
    }
}
