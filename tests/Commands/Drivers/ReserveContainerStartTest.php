<?php

declare(strict_types=1);

namespace Tests\Commands\Drivers;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ReserveContainerStartCommand::class)]
final class ReserveContainerStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_reserved_turn_keeps_its_first_start_digest(): void
    {
        $agent = $this->journal->owner()->createAgent('Writer');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('The agent runs no session.');
        $request = TurnRequest::forSession($session, 'Review the draft.', []);

        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));
        $command = new ReserveContainerStartCommand($request->sessionId, $request->id);
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'container start reservation', $command);

        $turn = $session->turns()->find($request->id) ?? $this->fail('No turn was reserved.');
        $digest = $turn->container_start_digest;
        $this->assertIsString($digest);
        $this->assertSame(64, strlen($digest));

        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'container start reservation', $command);

        $this->assertSame($digest, $turn->refresh()->container_start_digest);
    }
}
