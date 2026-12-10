<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Jobs\WatchTurn;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ConfirmTurnStartCommand::class)]
final class ConfirmTurnStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_reserved_turn_keeps_its_first_confirmed_container(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request));

        $this->journal->asSystem(new ConfirmTurnStartCommand($request->sessionId, $request->id, 'verified-container'));
        $this->journal->asSystem(new ConfirmTurnStartCommand($request->sessionId, $request->id, 'late-container'));

        $turn = $session->turns()->findOrFail($request->id);
        $this->assertSame(SessionTurnStatus::Running, $turn->status);
        $this->assertSame('verified-container', $turn->container_id);
        $this->assertNotNull($turn->container_up_at);
        $this->assertSame('verified-container', $session->refresh()->container_id);
        Queue::assertPushed(WatchTurn::class, 1);
    }
}
