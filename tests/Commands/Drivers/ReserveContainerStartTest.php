<?php

declare(strict_types=1);

namespace Tests\Commands\Drivers;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Exceptions\StartRefused;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\TurnRequest;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ReserveContainerStartCommand::class)]
final class ReserveContainerStartTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_reserved_turn_keeps_its_first_start_descriptor(): void
    {
        $agent = $this->journal->owner()->createAgent('Writer');
        $session = AgentSessionResolver::liveOf($agent->id)->optional()->resolve()->getOrElse(null) ?? $this->fail('The agent runs no session.');
        $request = TurnRequest::forSession($session, 'Review the draft.', []);

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));
        $command = new ReserveContainerStartCommand($request->id);
        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'container start reservation', $command);

        $turn = SessionTurnResolver::ofRequest($request->id)->optional()->resolve()->getOrElse(null) ?? $this->fail('No turn was reserved.');
        $digest = $turn->container_start_digest;
        $this->assertIsString($digest);
        $this->assertSame(64, strlen($digest));

        $this->journal->runAsJournal(CommandEntry::DriverWorker, 'container start reservation', $command);

        $this->assertSame($digest, $turn->refresh()->container_start_digest);
        $this->assertThrows(
            fn () => $turn->assertContainerStart(str_repeat('0', 64)),
            StartRefused::class,
        );
    }
}
