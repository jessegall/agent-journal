<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\BindAgentContainer\BindAgentContainerCommand;
use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Jobs\WatchTurn;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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

        $this->journal->withSessionDriverLock($session, function () use ($request): void {
            $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new ReserveContainerStartCommand($request->sessionId, $request->id, hash('sha256', 'descriptor')),
            );
            $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new BindAgentContainerCommand($request->sessionId, $request->id, 'verified-container'),
            );

            $wrong = $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new ConfirmTurnStartCommand($request->sessionId, $request->id, 'late-container'),
            );
            $first = $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new ConfirmTurnStartCommand($request->sessionId, $request->id, 'verified-container'),
            );
            $same = $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new ConfirmTurnStartCommand($request->sessionId, $request->id, 'verified-container'),
            );

            $this->assertFalse($wrong->get());
            $this->assertTrue($first->get());
            $this->assertTrue($same->get());
        });

        $turn = $session->turns()->findOrFail($request->id);
        $this->assertSame(SessionTurnStatus::Running, $turn->status);
        $this->assertSame('verified-container', $turn->container_id);
        $this->assertSame('verified-container', $session->refresh()->container_id);
        Queue::assertPushed(WatchTurn::class, 1);
    }
}
