<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\BindAgentContainer\BindAgentContainerCommand;
use App\Agents\Commands\ClaimContainerStart\ClaimContainerStartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ClaimContainerStartCommand::class)]
final class ClaimContainerStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_only_the_first_claim_for_the_bound_id_grants_a_start(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Continue.', []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->withSessionDriverLock($session, fn () => $this->claim($request));

        $turn = $session->turns()->findOrFail($request->id);
        $this->assertNotNull($turn->start_claimed_at);
        $this->assertSame(SessionTurnStatus::Reserved, $turn->status);
    }

    private function claim(TurnRequest $request): void
    {
        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'turn start',
            new ReserveContainerStartCommand($request->sessionId, $request->id, hash('sha256', 'descriptor')),
        );
        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'turn start',
            new BindAgentContainerCommand($request->sessionId, $request->id, 'first-container'),
        );
        $claim = new ClaimContainerStartCommand($request->sessionId, $request->id, 'first-container');
        $other = new ClaimContainerStartCommand($request->sessionId, $request->id, 'other-container');

        $this->assertFalse($this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', $other)->get());
        $this->assertTrue($this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', $claim)->get());
        $this->assertFalse($this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', $claim)->get());
    }
}
