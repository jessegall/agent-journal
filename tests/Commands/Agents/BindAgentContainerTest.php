<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\BindAgentContainer\BindAgentContainerCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(BindAgentContainerCommand::class)]
final class BindAgentContainerTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_bound_id_does_not_change_or_mark_the_turn_running(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Continue.', []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->withSessionDriverLock($session, fn () => $this->bind($request));

        $turn = $session->turns()->findOrFail($request->id);
        $this->assertSame('first-container', $turn->container_id);
        $this->assertSame(SessionTurnStatus::Reserved, $turn->status);
    }

    private function bind(TurnRequest $request): void
    {
        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'turn start',
            new ReserveContainerStartCommand($request->sessionId, $request->id, hash('sha256', 'descriptor')),
        );
        $first = new BindAgentContainerCommand($request->sessionId, $request->id, 'first-container');
        $other = new BindAgentContainerCommand($request->sessionId, $request->id, 'other-container');

        $this->assertTrue($this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', $first)->get());
        $this->assertTrue($this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', $first)->get());
        $this->assertFalse($this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', $other)->get());
    }
}
