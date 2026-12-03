<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ConfirmTurnLaunch\ConfirmTurnLaunchCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Jobs\WatchTurn;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ConfirmTurnLaunchCommand::class)]
final class ConfirmTurnLaunchTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_reserved_turn_keeps_its_first_confirmed_container(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request));

        $this->journal->asSystem(new ConfirmTurnLaunchCommand($request->id, 'verified-container'));
        $this->journal->asSystem(new ConfirmTurnLaunchCommand($request->id, 'late-container'));

        $turn = SessionTurn::findById($request->id);
        $this->assertSame(SessionTurnStatus::Running, $turn->status);
        $this->assertSame('verified-container', $turn->container_id);
        $this->assertSame('verified-container', $session->refresh()->container_id);
        Queue::assertPushed(WatchTurn::class, 1);
    }
}
